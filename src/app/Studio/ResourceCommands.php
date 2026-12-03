<?php

namespace App\Studio;

use App\Models\StudioResource;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

class ResourceCommands
{
    /** @param array{kind: string, url?: ?string, summary?: ?string} $input */
    public function register(array $input): StudioResource
    {
        $kind = ResourceKind::from($input['kind']);

        return StudioResource::query()->create([
            'kind' => $kind,
            ...$this->validatedDetails($kind, $input),
        ]);
    }

    /** @param array{kind?: string, url?: ?string, summary?: ?string} $input */
    public function update(StudioResource $resource, array $input): void
    {
        if (array_key_exists('kind', $input) && $input['kind'] !== $resource->kind->value) {
            throw ValidationException::withMessages(['kind' => '登録済みの種類は変更できません。']);
        }

        $details = $this->validatedDetails($resource->kind, $input);

        if ($details !== []) {
            $resource->newQuery()->whereKey($resource->getKey())->update($details);
        }
    }

    public function attach(string $articleId, int $materialId): void
    {
        $article = StudioResource::query()
            ->where('kind', ResourceKind::Article->value)
            ->findOrFail($articleId);
        $material = StudioResource::query()->find($materialId);

        if ($material === null || $material->kind === ResourceKind::Article) {
            throw ValidationException::withMessages(['material_id' => '登録済みの音声・動画・写真・原稿を選んでください。']);
        }

        $article->materials()->newPivotStatement()->upsert(
            [['article_id' => $article->getKey(), 'material_id' => $material->getKey()]],
            ['article_id', 'material_id'],
            ['article_id'],
        );
    }

    /**
     * @param  array{kind?: string, url?: ?string, summary?: ?string}  $input
     * @return array{url?: ?string, summary?: ?string}
     */
    private function validatedDetails(ResourceKind $kind, array $input): array
    {
        $errors = $kind->fieldErrors($input['url'] ?? null, $input['summary'] ?? null);

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        $fields = [];

        if ($kind->urlLabel() !== null) {
            $fields[] = 'url';
        }

        if ($kind->hasSummary()) {
            $fields[] = 'summary';
        }

        return Arr::only($input, $fields);
    }
}
