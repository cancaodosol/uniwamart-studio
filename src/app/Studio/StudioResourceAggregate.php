<?php

namespace App\Studio;

use App\Studio\Events\ArticleManuscriptUrlRecorded;
use App\Studio\Events\MaterialAttachedToArticle;
use App\Studio\Events\PublicationInfoRecorded;
use App\Studio\Events\RecordingWaitCleared;
use App\Studio\Events\RecordingWaitMarked;
use App\Studio\Events\ResourceCommentDeleted;
use App\Studio\Events\ResourceCommentEdited;
use App\Studio\Events\ResourceCommentPosted;
use App\Studio\Events\ResourceDetailsUpdated;
use App\Studio\Events\ResourceFileAttached;
use App\Studio\Events\ResourceProgressRecorded;
use App\Studio\Events\ResourceProjectChanged;
use App\Studio\Events\ResourceRegistered;
use App\Studio\Events\ResourceRenamed;
use App\Studio\Events\ResourceRetired;
use App\Studio\Events\StageAssigneesRecorded;
use App\Studio\Exceptions\ResourceRuleViolation;
use Spatie\EventSourcing\AggregateRoots\AggregateRoot;

/**
 * Studio Resource 一件の書き込みモデル。
 *
 * 進捗は種類に合う値ならどの値からでも登録・訂正でき、順序や通過工程を強制しない。
 * 公開予約済み・公開済みは公開先で起きた結果の記録で、公開情報の保存では進捗を変えない。
 * 状態が変わらない操作はイベントを記録しない。
 */
final class StudioResourceAggregate extends AggregateRoot
{
    private ?ResourceKind $kind = null;

    public const NAME_MAX_LENGTH = 255;

    private ?string $name = null;

    private ?string $url = null;

    private ?string $summary = null;

    private ?string $manuscriptUrl = null;

    private bool $retired = false;

    private ?string $projectUuid = null;

    /** @var array<string, array{body: string, deleted: bool}> コメント id => 本文と削除済みか */
    private array $comments = [];

    private ?ResourceProgress $progress = null;

    private bool $waitingForRecording = false;

    /** @var array<string, true> */
    private array $materialUuids = [];

    /** @var array{plannedOn: ?string, publishedOn: ?string, destinations: list<array{medium: string, url: ?string}>} */
    private array $publication = ['plannedOn' => null, 'publishedOn' => null, 'destinations' => []];

    /** @var array<string, list<string>> */
    private array $assignees = [];

    public function register(
        ResourceKind $kind,
        string $name,
        ?string $url,
        ?string $summary,
        ?ResourceProgress $progress = null,
        ?string $manuscriptUrl = null,
        ?string $projectUuid = null,
    ): static {
        $this->guardNotRegistered();

        if (! $kind->isRegistrable()) {
            throw ResourceRuleViolation::on('kind', '原稿は登録できません。記事の「原稿 URL」に登録してください。');
        }

        $name = $this->guardName($name);
        $this->guardDetails($kind, $url, $summary);

        if ($progress !== null) {
            $this->guardProgress($kind, $progress);
        }

        if ($manuscriptUrl !== null) {
            $this->guardManuscriptUrl($kind);
        }

        $this->recordThat(new ResourceRegistered($kind->value, $url, $summary, $name));

        if ($progress !== null) {
            $this->recordThat(new ResourceProgressRecorded($progress->value));
        }

        if ($manuscriptUrl !== null) {
            $this->recordThat(new ArticleManuscriptUrlRecorded($manuscriptUrl));
        }

        if ($projectUuid !== null) {
            $this->recordThat(new ResourceProjectChanged($projectUuid));
        }

        return $this;
    }

    /**
     * 所属するプロジェクトを移す。null で所属を外す。同じプロジェクトを選び直したときは記録しない。
     * プロジェクトが存在するかは別 Aggregate の事実なので、呼び出し側が Read Model で確かめてから渡す。
     * 記事と素材の所属は互いに縛らない。
     */
    public function changeProject(?string $projectUuid): static
    {
        $this->registeredKind();

        if ($projectUuid === $this->projectUuid) {
            return $this;
        }

        return $this->recordThat(new ResourceProjectChanged($projectUuid));
    }

    /** 名前の導入前に保存された Resource を取り込む。名前は後から rename() で付ける。 */
    public function importLegacy(ResourceKind $kind, ?string $url, ?string $summary): static
    {
        $this->guardNotRegistered();
        $this->guardDetails($kind, $url, $summary);

        return $this->recordThat(new ResourceRegistered($kind->value, $url, $summary));
    }

    /** 名前は空にできない。同じ名前の Resource があってもよい。 */
    public function rename(string $name): static
    {
        $this->registeredKind();
        $name = $this->guardName($name);

        if ($name === $this->name) {
            return $this;
        }

        return $this->recordThat(new ResourceRenamed($name));
    }

    /**
     * 渡された項目だけを変更し、渡されなかった項目は現在の値を保つ。
     *
     * @param  array{url?: ?string, summary?: ?string}  $changes
     */
    public function updateDetails(?ResourceKind $requestedKind, array $changes): static
    {
        $kind = $this->registeredKind();

        if ($requestedKind !== null && $requestedKind !== $kind) {
            throw ResourceRuleViolation::on('kind', '登録済みの種類は変更できません。');
        }

        $this->guardDetails($kind, $changes['url'] ?? null, $changes['summary'] ?? null);

        $url = array_key_exists('url', $changes) ? $changes['url'] : $this->url;
        $summary = array_key_exists('summary', $changes) ? $changes['summary'] : $this->summary;

        if ($url === $this->url && $summary === $this->summary) {
            return $this;
        }

        return $this->recordThat(new ResourceDetailsUpdated($url, $summary));
    }

    /** 記事の原稿の URL を記録する。null で消せる。URL の形式は問わない。 */
    public function recordManuscriptUrl(?string $url): static
    {
        $this->guardManuscriptUrl($this->registeredKind());

        if ($url === $this->manuscriptUrl) {
            return $this;
        }

        return $this->recordThat(new ArticleManuscriptUrlRecorded($url));
    }

    /**
     * 素材の種類は別 Aggregate の事実なので、呼び出し側が Read Model から渡す。
     * 原稿は廃止したため紐付けられない（取り込み前の紐付けを記録し直す場合だけ $legacy で許す）。
     */
    public function attachMaterial(string $materialUuid, ResourceKind $materialKind, bool $legacy = false): static
    {
        if ($this->registeredKind() !== ResourceKind::Article) {
            throw ResourceRuleViolation::on('material_id', '素材を紐付けられるのは記事のみです。');
        }

        if ($materialKind === ResourceKind::Article || ($materialKind === ResourceKind::Draft && ! $legacy)) {
            throw ResourceRuleViolation::on('material_id', '登録済みの音声・動画・写真を選んでください。');
        }

        if (isset($this->materialUuids[$materialUuid])) {
            return $this;
        }

        return $this->recordThat(new MaterialAttachedToArticle($materialUuid));
    }

    public function recordProgress(ResourceProgress $progress): static
    {
        $this->guardProgress($this->registeredKind(), $progress);

        if ($progress === $this->progress) {
            return $this;
        }

        return $this->recordThat(new ResourceProgressRecorded($progress->value));
    }

    /** 収録待ちは進捗と独立しており、付け外ししても進捗は変わらない。 */
    public function setWaitingForRecording(bool $waiting): static
    {
        if (! $this->registeredKind()->canWaitForRecording()) {
            throw ResourceRuleViolation::on('waiting', '収録待ちを設定できるのは記事のみです。');
        }

        if ($waiting === $this->waitingForRecording) {
            return $this;
        }

        return $this->recordThat($waiting ? new RecordingWaitMarked : new RecordingWaitCleared);
    }

    /**
     * 予定日・実績日・公開先を Resource 単位でまとめて置き換える。進捗は変えない。
     * 公開先は 1 つ（媒体と任意の URL）。URL だけを記録することはできない。
     * イベントの形（公開先のリスト）は変えず、0 件か 1 件に限る。
     */
    public function recordPublication(?string $plannedOn, ?string $publishedOn, ?PublicationMedium $medium, ?string $url): static
    {
        if (! $this->registeredKind()->tracksProduction()) {
            throw ResourceRuleViolation::on('publication', '公開情報を記録できるのは音声・動画・記事のみです。');
        }

        if ($medium === null && $url !== null) {
            throw ResourceRuleViolation::on('publication_url', '公開先 URL を入力したときは、公開先を選んでください。');
        }

        $destinations = $medium === null ? [] : [['medium' => $medium->value, 'url' => $url]];
        $publication = ['plannedOn' => $plannedOn, 'publishedOn' => $publishedOn, 'destinations' => $destinations];

        if ($publication === $this->publication) {
            return $this;
        }

        return $this->recordThat(new PublicationInfoRecorded($plannedOn, $publishedOn, $destinations));
    }

    /** コメントを投稿する。進捗管理者なら誰でも投稿・編集・削除でき、誰が行ったかを残す。 */
    public function postComment(string $commentId, int $authorId, string $body): static
    {
        $this->registeredKind();

        if (isset($this->comments[$commentId])) {
            throw ResourceRuleViolation::on('comment', 'このコメントは投稿済みです。');
        }

        return $this->recordThat(new ResourceCommentPosted($commentId, $authorId, CommentBody::guard($body)));
    }

    /** 本文が変わらなければ記録しない。削除済みのコメントは編集できない。 */
    public function editComment(string $commentId, int $editorId, string $body): static
    {
        $current = $this->visibleCommentBody($commentId);
        $body = CommentBody::guard($body);

        if ($body === $current) {
            return $this;
        }

        return $this->recordThat(new ResourceCommentEdited($commentId, $body, $editorId));
    }

    /** 論理削除。削除したコメントは編集も再削除もできない。 */
    public function deleteComment(string $commentId, int $actorId): static
    {
        $this->visibleCommentBody($commentId);

        return $this->recordThat(new ResourceCommentDeleted($commentId, $actorId));
    }

    /**
     * 指定した工程の依頼先だけを置き換える。依頼先は名前の記録で、Studio の権限とは結び付かない。
     *
     * @param  list<string>  $assignees
     */
    public function recordStageAssignees(ProductionStage $stage, array $assignees): static
    {
        $this->registeredKind();

        $normalized = array_values(array_unique(array_filter(
            array_map(fn (string $name) => trim($name), $assignees),
            fn (string $name) => $name !== '',
        )));

        if ($normalized === ($this->assignees[$stage->value] ?? [])) {
            return $this;
        }

        return $this->recordThat(new StageAssigneesRecorded($stage->value, $normalized));
    }

    /**
     * 保存に成功したファイルをまとめて追加する。1 件でも追加できなければ 1 件も記録しない。
     * 既存のファイルは置き換えず、記事などの参照元にはコピーしない。
     *
     * @param  list<array{fileId: string, type: ResourceFileType, disk: string, path: string, originalName: string, mimeType: string, size: int}>  $files
     */
    public function attachFiles(array $files): static
    {
        $kind = $this->registeredKind();

        if ($files === []) {
            throw ResourceRuleViolation::on('files', '保存するファイルを選んでください。');
        }

        if ($kind->fileType() === null) {
            throw ResourceRuleViolation::on('files', $kind->label().'にはファイルを保存できません。');
        }

        foreach ($files as $file) {
            if ($file['type'] !== $kind->fileType()) {
                throw ResourceRuleViolation::on('files', $kind->label().'に保存できるのは'.$kind->fileType()->label().'のみです。');
            }
        }

        foreach ($files as $file) {
            $this->recordThat(new ResourceFileAttached(
                $file['fileId'], $file['type']->value, $file['disk'], $file['path'],
                $file['originalName'], $file['mimeType'], $file['size'],
            ));
        }

        return $this;
    }

    /**
     * 廃止した原稿を一覧・素材から外す。原稿の URL と概要文は、呼び出し側が先に記事へ移しておく。
     * 廃止は原稿だけに使い、すでに廃止済みなら何も記録しない。
     */
    public function retire(): static
    {
        if ($this->retired) {
            return $this;
        }

        if ($this->registeredKind() !== ResourceKind::Draft) {
            throw ResourceRuleViolation::on('resource', '廃止できるのは原稿のみです。');
        }

        return $this->recordThat(new ResourceRetired);
    }

    protected function applyResourceRegistered(ResourceRegistered $event): void
    {
        $this->kind = ResourceKind::from($event->kind);
        $this->name = $event->name;
        $this->url = $event->url;
        $this->summary = $event->summary;
    }

    protected function applyResourceRenamed(ResourceRenamed $event): void
    {
        $this->name = $event->name;
    }

    protected function applyResourceDetailsUpdated(ResourceDetailsUpdated $event): void
    {
        $this->url = $event->url;
        $this->summary = $event->summary;
    }

    protected function applyArticleManuscriptUrlRecorded(ArticleManuscriptUrlRecorded $event): void
    {
        $this->manuscriptUrl = $event->url;
    }

    protected function applyResourceProjectChanged(ResourceProjectChanged $event): void
    {
        $this->projectUuid = $event->projectUuid;
    }

    protected function applyResourceRetired(ResourceRetired $event): void
    {
        $this->retired = true;
    }

    protected function applyMaterialAttachedToArticle(MaterialAttachedToArticle $event): void
    {
        $this->materialUuids[$event->materialUuid] = true;
    }

    protected function applyResourceProgressRecorded(ResourceProgressRecorded $event): void
    {
        $this->progress = ResourceProgress::from($event->progress);
    }

    protected function applyRecordingWaitMarked(RecordingWaitMarked $event): void
    {
        $this->waitingForRecording = true;
    }

    protected function applyRecordingWaitCleared(RecordingWaitCleared $event): void
    {
        $this->waitingForRecording = false;
    }

    protected function applyPublicationInfoRecorded(PublicationInfoRecorded $event): void
    {
        // 公開先を複数記録していた頃のイベントは、先頭の 1 件を公開先とみなす。
        $this->publication = [
            'plannedOn' => $event->plannedOn,
            'publishedOn' => $event->publishedOn,
            'destinations' => array_slice($event->destinations, 0, 1),
        ];
    }

    protected function applyResourceCommentPosted(ResourceCommentPosted $event): void
    {
        $this->comments[$event->commentId] = ['body' => $event->body, 'deleted' => false];
    }

    protected function applyResourceCommentEdited(ResourceCommentEdited $event): void
    {
        $this->comments[$event->commentId]['body'] = $event->body;
    }

    protected function applyResourceCommentDeleted(ResourceCommentDeleted $event): void
    {
        $this->comments[$event->commentId]['deleted'] = true;
    }

    protected function applyStageAssigneesRecorded(StageAssigneesRecorded $event): void
    {
        $this->assignees[$event->stage] = $event->assignees;
    }

    private function registeredKind(): ResourceKind
    {
        if ($this->retired) {
            throw ResourceRuleViolation::on('resource', 'この Resource は廃止済みです。');
        }

        return $this->kind ?? throw ResourceRuleViolation::on('resource', 'Resource が登録されていません。');
    }

    private function visibleCommentBody(string $commentId): string
    {
        $this->registeredKind();
        $comment = $this->comments[$commentId] ?? null;

        if ($comment === null || $comment['deleted']) {
            throw ResourceRuleViolation::on('comment', 'このコメントは見つかりません。削除済みの可能性があります。');
        }

        return $comment['body'];
    }

    private function guardManuscriptUrl(ResourceKind $kind): void
    {
        if ($kind !== ResourceKind::Article) {
            throw ResourceRuleViolation::on('manuscript_url', '原稿 URL を登録できるのは記事のみです。');
        }
    }

    private function guardNotRegistered(): void
    {
        if ($this->kind !== null) {
            throw ResourceRuleViolation::on('kind', 'この Resource は登録済みです。');
        }
    }

    private function guardName(string $name): string
    {
        $name = trim($name);

        if ($name === '') {
            throw ResourceRuleViolation::on('name', '名前を入力してください。');
        }

        if (mb_strlen($name) > self::NAME_MAX_LENGTH) {
            throw ResourceRuleViolation::on('name', '名前は'.self::NAME_MAX_LENGTH.'文字以内で入力してください。');
        }

        return $name;
    }

    private function guardDetails(ResourceKind $kind, ?string $url, ?string $summary): void
    {
        $errors = $kind->fieldErrors($url, $summary);

        if ($errors !== []) {
            throw ResourceRuleViolation::withErrors($errors);
        }
    }

    private function guardProgress(ResourceKind $kind, ResourceProgress $progress): void
    {
        if (! $kind->tracksProduction()) {
            throw ResourceRuleViolation::on('progress', $kind->label().'には制作進捗を記録できません。');
        }

        if (! $kind->allowsProgress($progress)) {
            throw ResourceRuleViolation::on('progress', $kind->label().'の進捗として選べない値です。');
        }
    }
}
