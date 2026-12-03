<?php

namespace Tests\Feature;

use App\Models\StudioResource;
use App\Models\StudioResourceFile;
use App\Models\User;
use App\Studio\ResourceCommands;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/** Issue #5「Studio で音声・写真のファイルを保存し閲覧する」の受け入れ条件。 */
class StudioResourceFilesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->actingAsStudioManager();
    }

    public function test_an_audio_file_is_saved_to_the_audio_resource_and_can_be_opened_from_its_detail(): void
    {
        $audio = $this->register('audio');
        $this->get($audio)->assertOk()
            ->assertSee('action="'.$audio.'/files"', false)
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('accept=".mp3,.m4a,.aac,.wav,.ogg"', false);

        $this->post($audio.'/files', ['files' => [UploadedFile::fake()->createWithContent('収録 第1回.mp3', str_repeat('a', 300 * 1024))]])
            ->assertRedirect($audio)->assertSessionHasNoErrors()->assertSessionHas('status', '1 件のファイルを保存しました。');

        $detail = $this->get($audio)->assertOk();
        $fileUrl = $this->nodeValues($detail, '//ul[@id="saved-files"]//audio/@src');
        $this->assertCount(1, $fileUrl);
        $this->assertSame(['収録 第1回.mp3'], $this->nodeValues($detail, '//ul[@id="saved-files"]//a'));

        $file = $this->get($fileUrl[0])->assertOk()->assertHeader('Content-Type', 'audio/mpeg');
        $this->assertStringStartsWith('inline;', $file->headers->get('Content-Disposition'));
        $this->assertSame(300 * 1024, $file->baseResponse->getFile()->getSize());

        $this->get($fileUrl[0], ['Range' => 'bytes=0-99'])->assertStatus(206)->assertHeader('Content-Length', '100');
    }

    public function test_photos_from_one_shoot_are_kept_with_the_folder_url_on_a_single_resource(): void
    {
        $folder = 'https://drive.google.com/drive/folders/shoot-2026-12';
        $shoot = $this->register('photo', ['url' => $folder]);

        $this->post($shoot.'/files', ['files' => [
            UploadedFile::fake()->image('IMG_0001.jpg'),
            UploadedFile::fake()->image('IMG_0002.png'),
        ]])->assertRedirect($shoot)->assertSessionHasNoErrors();

        $detail = $this->get($shoot)->assertOk()->assertSee('href="'.$folder.'"', false);
        $this->assertSame(['IMG_0001.jpg', 'IMG_0002.png'], $this->nodeValues($detail, '//ul[@id="saved-files"]//img/@alt'));
        $firstPhotos = $this->nodeValues($detail, '//ul[@id="saved-files"]//img/@src');

        $this->post($shoot.'/files', ['files' => [UploadedFile::fake()->image('IMG_0003.webp')]])->assertSessionHasNoErrors();

        $detail = $this->get($shoot)->assertOk()->assertSee('href="'.$folder.'"', false);
        $photos = $this->nodeValues($detail, '//ul[@id="saved-files"]//img/@src');
        $this->assertCount(3, $photos);
        $this->assertSame($firstPhotos, array_slice($photos, 0, 2));
        foreach ($photos as $photo) {
            $this->get($photo)->assertOk();
        }

        // 写真は撮影単位の 1 件の Resource のままで、写真ごとの Resource は増えない。
        $this->assertSame([$shoot], $this->nodeValues($this->get(route('studio.resources.index')), '//table[@id="resource-list"]/tbody/tr/td[1]/a/@href'));
    }

    public function test_two_articles_open_the_same_saved_files_of_a_shared_material(): void
    {
        $audio = $this->register('audio');
        $shoot = $this->register('photo');
        $this->post($audio.'/files', ['files' => [UploadedFile::fake()->create('talk.m4a', 50, 'audio/mp4')]]);
        $this->post($shoot.'/files', ['files' => [UploadedFile::fake()->image('cover.jpg')]]);

        $articles = [$this->register('article'), $this->register('article')];
        $seen = [];

        foreach ($articles as $article) {
            foreach ([$audio, $shoot] as $material) {
                $this->post($article.'/materials', ['material_id' => basename($material)])->assertSessionHasNoErrors();
            }

            foreach ($this->nodeValues($this->get($article), '//ul[@id="linked-materials"]/li/a/@href') as $material) {
                $seen[$article][] = $this->nodeValues($this->get($material), '//ul[@id="saved-files"]//a/@href');
            }
        }

        $this->assertSame($seen[$articles[0]], $seen[$articles[1]]);
        $this->assertCount(2, StudioResourceFile::all());
    }

    public function test_unsupported_files_are_reported_and_nothing_from_that_batch_is_saved(): void
    {
        $shoot = $this->register('photo');
        $this->post($shoot.'/files', ['files' => [UploadedFile::fake()->image('saved.jpg')]]);
        $saved = $this->savedFileUrls($shoot);

        foreach ([
            [UploadedFile::fake()->image('ok.jpg'), UploadedFile::fake()->create('voice.mp3', 10, 'audio/mpeg')],
            [UploadedFile::fake()->create('fake.jpg', 10, 'text/plain')],
            [UploadedFile::fake()->create('vector.svg', 10, 'image/svg+xml')],
            [UploadedFile::fake()->image('huge.jpg')->size(20 * 1024 + 1)],
        ] as $batch) {
            $this->from($shoot)->post($shoot.'/files', ['files' => $batch])
                ->assertRedirect($shoot)->assertSessionHasErrors('files.*');
        }

        $this->from($shoot)->post($shoot.'/files', [])->assertSessionHasErrors('files');
        $this->assertSame($saved, $this->savedFileUrls($shoot));
        $this->assertCount(1, Storage::disk('local')->allFiles());
        $this->get($saved[0])->assertOk();

        $audio = $this->register('audio');
        $this->from($audio)->post($audio.'/files', ['files' => [UploadedFile::fake()->image('photo.jpg')]])
            ->assertSessionHasErrors('files.0');
        $video = $this->register('video');
        $this->from($video)->post($video.'/files', ['files' => [UploadedFile::fake()->create('clip.mp3', 10, 'audio/mpeg')]])
            ->assertSessionHasErrors('files');
        $this->get($video)->assertOk()->assertDontSee('name="files[]"', false);
        $this->assertCount(1, Storage::disk('local')->allFiles());
    }

    public function test_the_screen_tells_that_rejected_files_were_not_saved(): void
    {
        $audio = $this->register('audio');
        $this->from($audio)->post($audio.'/files', ['files' => [UploadedFile::fake()->create('memo.txt', 1, 'text/plain')]]);

        $alert = $this->nodeValues($this->get($audio), '//*[@id="files-error" and @role="alert"]')[0] ?? '';
        $this->assertStringContainsString('ファイルは保存されませんでした。', $alert);
        $this->assertStringContainsString('「memo.txt」 は保存できません。', $alert);
    }

    public function test_a_failed_upload_or_storage_keeps_the_existing_files(): void
    {
        $audio = $this->register('audio');
        $this->post($audio.'/files', ['files' => [UploadedFile::fake()->create('first.mp3', 10, 'audio/mpeg')]]);
        $saved = $this->savedFileUrls($audio);

        $partial = new UploadedFile(UploadedFile::fake()->create('second.mp3', 10, 'audio/mpeg')->getPathname(), 'second.mp3', 'audio/mpeg', UPLOAD_ERR_PARTIAL, true);
        $this->from($audio)->post($audio.'/files', ['files' => [$partial]])->assertSessionHasErrors('files.0');

        // 保存先に書き込めない場合。
        Storage::disk('local')->put('blocker', 'ディレクトリを作れないようにするファイル');
        config(['filesystems.disks.broken' => ['driver' => 'local', 'root' => Storage::disk('local')->path('blocker').'/studio']]);
        config(['studio.files_disk' => 'broken']);
        $this->from($audio)->post($audio.'/files', ['files' => [UploadedFile::fake()->create('third.mp3', 10, 'audio/mpeg')]])
            ->assertRedirect($audio)->assertSessionHasErrors('files');
        config(['studio.files_disk' => 'local']);

        $this->assertSame($saved, $this->savedFileUrls($audio));
        $this->get($saved[0])->assertOk();
        $this->assertCount(1, StudioResourceFile::all());
        $this->assertCount(2, Storage::disk('local')->allFiles()); // 保存済みの 1 件と blocker
    }

    public function test_files_stored_before_the_aggregate_rejects_them_are_removed(): void
    {
        $video = StudioResource::query()->findOrFail(basename($this->register('video')));

        try {
            app(ResourceCommands::class)->attachFiles($video, [UploadedFile::fake()->create('clip.mp3', 10, 'audio/mpeg')]);
            $this->fail('動画へのファイル保存が拒否されませんでした。');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('files', $exception->errors());
        }

        $this->assertSame([], Storage::disk('local')->allFiles());
        $this->assertDatabaseCount('studio_resource_files', 0);
    }

    public function test_a_post_over_the_size_limit_shows_that_nothing_was_saved(): void
    {
        $audio = $this->register('audio');

        $this->call('POST', $audio.'/files', server: ['CONTENT_LENGTH' => (string) (1024 ** 4), 'HTTP_REFERER' => $audio])
            ->assertStatus(413)->assertSee('今回選んだファイルは 1 件も保存していません。')->assertSee('href="'.$audio.'"', false);
        $this->assertDatabaseCount('studio_resource_files', 0);
    }

    public function test_only_studio_managers_can_list_open_or_upload_files(): void
    {
        $audio = $this->register('audio');
        $this->post($audio.'/files', ['files' => [UploadedFile::fake()->create('first.mp3', 10, 'audio/mpeg')]]);
        $fileUrl = $this->savedFileUrls($audio)[0];
        $upload = fn () => $this->post($audio.'/files', ['files' => [UploadedFile::fake()->create('x.mp3', 10, 'audio/mpeg')]]);

        auth()->logout();
        $this->get($audio)->assertRedirect(route('login'));
        $this->get($fileUrl)->assertRedirect(route('login'));
        $upload()->assertRedirect(route('login'));
        $this->get(route('studio.resources.index'))->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create());
        $this->get($audio)->assertForbidden();
        $this->get($fileUrl)->assertForbidden();
        $upload()->assertForbidden();
        $this->get(route('dashboard'))->assertOk()->assertDontSee(route('studio.resources.index'));

        $this->assertCount(1, Storage::disk('local')->allFiles());
        $this->assertDatabaseCount('studio_resource_files', 1);

        $this->actingAsStudioManager();
        $this->get($fileUrl)->assertOk();
        $this->get(route('dashboard'))->assertOk()->assertSee(route('studio.resources.index'));
    }

    public function test_a_file_of_another_resource_cannot_be_opened_through_this_resource(): void
    {
        $first = $this->register('audio');
        $second = $this->register('audio');
        $this->post($first.'/files', ['files' => [UploadedFile::fake()->create('a.mp3', 10, 'audio/mpeg')]]);
        $fileId = basename($this->savedFileUrls($first)[0]);

        $this->get($second.'/files/'.$fileId)->assertNotFound();
    }

    public function test_saved_files_survive_replaying_the_events(): void
    {
        $shoot = $this->register('photo');
        $this->post($shoot.'/files', ['files' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg')]]);
        $before = $this->savedFileUrls($shoot);

        Artisan::call('event-sourcing:replay', ['--no-interaction' => true]);

        $this->assertSame($before, $this->savedFileUrls($shoot));
        $this->get($before[1])->assertOk();
    }

    private function register(string $kind, array $fields = []): string
    {
        return $this->post(route('studio.resources.store'), ['name' => '取材メモ', 'kind' => $kind, ...$fields])
            ->assertRedirect()->assertSessionHasNoErrors()->headers->get('Location');
    }

    private function savedFileUrls(string $resource): array
    {
        return $this->nodeValues($this->get($resource)->assertOk(), '//ul[@id="saved-files"]/li/p/a/@href');
    }

    private function nodeValues(TestResponse $response, string $expression): array
    {
        $document = new DOMDocument;
        $document->loadHTML('<?xml encoding="UTF-8">'.$response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $nodes = (new DOMXPath($document))->query($expression);

        return array_map(fn ($node) => trim(preg_replace('/\s+/u', ' ', $node->nodeValue)), iterator_to_array($nodes));
    }
}
