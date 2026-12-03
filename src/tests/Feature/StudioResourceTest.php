<?php

namespace Tests\Feature;

use App\Models\StudioResource;
use App\Studio\ResourceCommands;
use App\Studio\ResourceKind;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class StudioResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAsStudioManager();
    }

    public function test_each_kind_can_be_registered_and_opened_from_the_catalog(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('href="'.route('studio.resources.index').'"', false);

        $emptyIndex = $this->get(route('studio.resources.index'))
            ->assertOk()
            ->assertSee('href="'.route('studio.resources.create').'"', false);
        $catalogRows = '//table[@id="resource-list"]/tbody/tr';
        $this->assertSame([], $this->nodeValues($emptyIndex, $catalogRows));

        $kinds = $this->get(route('studio.resources.create'))->assertOk();
        $detailUrls = [];

        foreach ([
            'audio' => ['音声', []],
            'video' => ['動画', []],
            'photo' => ['写真', ['url' => 'https://example.org/photos/folder-a']],
            'article' => ['記事', [
                'url' => 'https://example.org/blog/edit/1',
                'manuscript_url' => 'https://docs.google.com/document/d/draft-a/edit',
                'summary' => '取材の概要',
            ]],
        ] as $kind => [$label, $fields]) {
            $formUrl = route('studio.resources.create', $kind);
            $kinds->assertSee('href="'.$formUrl.'"', false);
            $form = $this->get($formUrl)->assertOk()
                ->assertSee('action="'.route('studio.resources.store').'"', false)
                ->assertSee('name="kind" value="'.$kind.'"', false)
                ->assertSee('name="_token"', false);

            foreach (array_keys($fields) as $name) {
                $form->assertSee('name="'.$name.'"', false);
            }

            $detailUrl = $this->registerResource($kind, $fields);
            $detailUrls[] = $detailUrl;

            $detail = $this->get($detailUrl)
                ->assertOk()->assertSee($label.' #'.basename($detailUrl));

            if (isset($fields['url'])) {
                $detail->assertSee('href="'.$fields['url'].'"', false);
            }

            if (isset($fields['summary'])) {
                $detail->assertSee($fields['summary']);
            }

            $this->assertDatabaseHas('studio_resources', [
                'id' => basename($detailUrl),
                'kind' => $kind,
                'url' => $fields['url'] ?? null,
                'summary' => $fields['summary'] ?? null,
            ]);
        }

        $index = $this->get(route('studio.resources.index'))->assertOk();
        $this->assertEqualsCanonicalizing($detailUrls, $this->nodeValues($index, $catalogRows.'/td[1]/a/@href'));

        $this->assertCount(4, array_unique($detailUrls));
        $this->assertDatabaseCount('studio_resources', 4);

        // 原稿は廃止したので、新しく登録できない。
        $kinds->assertDontSee('href="'.route('studio.resources.create', 'draft').'"', false);
        $this->get(route('studio.resources.create', 'draft'))->assertNotFound();
        $this->postJson(route('studio.resources.store'), ['name' => '原稿', 'kind' => 'draft'])
            ->assertUnprocessable()->assertJsonValidationErrors('kind');
        $this->assertDatabaseCount('studio_resources', 4);
    }

    public function test_editing_an_article_preserves_unsubmitted_values_and_its_materials(): void
    {
        $editor = 'https://example.org/blog/edit/1';
        $document = 'https://docs.google.com/document/d/draft-a/edit';
        $photo = $this->registerResource('photo', ['url' => 'https://example.org/photos/folder-a']);
        $article = $this->registerResource('article', ['url' => $editor, 'manuscript_url' => $document, 'summary' => '元の概要']);
        $this->attachMaterial($article, $photo);

        $this->get($article)->assertOk()->assertSee('href="'.$photo.'"', false)->assertSee('元の概要')
            ->assertSee('href="'.$document.'"', false);
        $edit = route('studio.resources.edit', basename($article));
        $this->get($edit)->assertOk()->assertSee('action="'.$article.'"', false)
            ->assertSee('name="_method" value="PATCH"', false)
            ->assertSee('value="'.$editor.'"', false)->assertSee('value="'.$document.'"', false)->assertSee('元の概要');

        $summary = '<取材メモ>を追記';
        $this->from($edit)->post($article, ['_method' => 'PATCH', 'summary' => $summary])->assertRedirect($article);

        $this->get($article)->assertOk()->assertSee($summary)->assertDontSee($summary, false)
            ->assertSee('href="'.$editor.'"', false)->assertSee('href="'.$document.'"', false)->assertSee('href="'.$photo.'"', false);
        $this->assertDatabaseHas('studio_article_materials', [
            'article_id' => basename($article), 'material_id' => basename($photo),
        ]);

        $this->patch($article, ['url' => '', 'manuscript_url' => '', 'summary' => ''])->assertRedirect($article);
        $this->assertDatabaseHas('studio_resources', [
            'id' => basename($article), 'kind' => 'article', 'url' => null, 'manuscript_url' => null, 'summary' => null,
        ]);
        $this->get($article)->assertOk()->assertDontSee('href="'.$document.'"', false)->assertDontSee($summary)
            ->assertSee('href="'.$photo.'"', false);
    }

    public function test_invalid_registration_and_editing_do_not_write_resource_values(): void
    {
        $form = route('studio.resources.create', 'article');
        $store = route('studio.resources.store');
        $summary = '入力途中';
        $redirect = $this->from($form)->post($store, ['name' => '取材メモ', 'kind' => 'article', 'url' => 'https://drive.google.com/drive/folders/abc', 'summary' => $summary])
            ->assertRedirect($form)->assertSessionHasErrors('url')->assertSessionHasInput('summary', $summary);
        $session = $redirect->getCookie(config('session.cookie'));
        $formWithErrors = $this->withCookie($session->getName(), $session->getValue())->get($form)->assertOk();
        $descriptions = $this->nodeValues(
            $formWithErrors,
            '//form//input[@name="url" and @aria-invalid="true"]/@aria-describedby',
        );
        $this->assertCount(1, $descriptions);
        $descriptionIds = preg_split('/\s+/', trim($descriptions[0]), -1, PREG_SPLIT_NO_EMPTY);
        $alertIds = $this->nodeValues($formWithErrors, '//*[@role="alert" and normalize-space(.) != ""]/@id');
        $this->assertNotEmpty(array_intersect($descriptionIds, $alertIds));
        $this->assertSame([$summary], $this->nodeValues($formWithErrors, '//form//textarea[@name="summary"]/text()'));
        $this->postJson($store, [])->assertUnprocessable()->assertJsonValidationErrors('kind');
        $this->postJson($store, ['name' => '取材メモ', 'kind' => 'other'])->assertUnprocessable()->assertJsonValidationErrors('kind');
        $this->postJson($store, ['name' => '取材メモ', 'kind' => 'photo', 'url' => 'javascript:alert(1)'])
            ->assertUnprocessable()->assertJsonValidationErrors('url');
        $this->assertDatabaseCount('studio_resources', 0);

        $folder = 'https://example.org/photos/folder-a';
        $photo = $this->registerResource('photo', ['url' => $folder]);
        $edit = route('studio.resources.edit', basename($photo));

        $this->from($edit)->patch($photo, ['kind' => 'draft', 'url' => 'https://example.org/photos/folder-b'])
            ->assertRedirect($edit)->assertSessionHasErrors('kind');
        $this->from($edit)->patch($photo, ['summary' => '適用外の概要', 'url' => 'https://example.org/photos/folder-c'])
            ->assertRedirect($edit)->assertSessionHasErrors('summary');

        $this->assertDatabaseHas('studio_resources', [
            'id' => basename($photo), 'kind' => 'photo', 'url' => $folder, 'summary' => null,
        ]);
        $this->get($photo)->assertOk()->assertSee('href="'.$folder.'"', false);

        $invalid = route('studio.resources.show', 999999);
        $this->get($invalid)->assertNotFound();
        $this->get($invalid.'/edit')->assertNotFound();
        $this->patchJson($invalid, ['url' => $folder])->assertNotFound();
        $this->get(route('studio.resources.create', 'other'))->assertNotFound();
    }

    public function test_articles_can_share_registered_materials_and_repeated_attachment_is_idempotent(): void
    {
        $audio = $this->registerResource('audio');
        $video = $this->registerResource('video');
        $photo = $this->registerResource('photo', ['url' => 'https://example.org/photos/shared']);
        $first = $this->registerResource('article', ['url' => 'https://example.org/blog/edit/1']);
        $second = $this->registerResource('article');

        $firstDetail = $this->get($first)->assertOk()
            ->assertSee('action="'.$this->materialsEndpoint($first).'"', false)
            ->assertSee('name="_token"', false);

        $this->assertSame(
            ['', basename($audio), basename($video), basename($photo)],
            $this->nodeValues($firstDetail, '//select[@name="material_id"]/option/@value'),
        );

        $before = StudioResource::query()->orderBy('id')->get()->toArray();
        foreach ([$audio, $photo, $video, $audio] as $material) {
            $this->attachMaterial($first, $material);
        }

        $this->assertSame([], $this->nodeValues($this->get($first)->assertOk(), '//select[@name="material_id"]/option/@value'));
        $secondDetail = $this->get($second)->assertOk();
        $this->assertSame(
            ['', basename($audio), basename($video), basename($photo)],
            $this->nodeValues($secondDetail, '//select[@name="material_id"]/option/@value'),
        );

        $this->attachMaterial($second, $audio);
        $this->attachMaterial($second, $photo);

        $this->assertSame([$audio, $video, $photo], $this->linkedMaterialUrls($this->get($first)->assertOk()));
        $this->assertSame([$audio, $photo], $this->linkedMaterialUrls($this->get($second)->assertOk()));
        $this->get($audio)->assertOk()->assertSee('音声 #'.basename($audio));
        $this->get($video)->assertOk()->assertSee('動画 #'.basename($video));
        $this->get($photo)->assertOk()->assertSee('href="https://example.org/photos/shared"', false);

        $this->assertSame($before, StudioResource::query()->orderBy('id')->get()->toArray());
        $this->assertDatabaseCount('studio_article_materials', 5);
    }

    public function test_invalid_attachment_keeps_the_existing_article_links(): void
    {
        $audio = $this->registerResource('audio');
        $photo = $this->registerResource('photo');
        $article = $this->registerResource('article');
        $otherArticle = $this->registerResource('article');
        $this->attachMaterial($article, $audio);

        foreach ([0, 'bad', 999999, basename($article), basename($otherArticle)] as $invalidId) {
            $this->from($article)->post($this->materialsEndpoint($article), ['material_id' => $invalidId])
                ->assertRedirect($article)->assertSessionHasErrors('material_id');
        }

        $this->post($this->materialsEndpoint($audio), ['material_id' => basename($photo)])->assertNotFound();
        $this->post(route('studio.resources.materials.store', 999999), ['material_id' => basename($audio)])->assertNotFound();
        $this->assertSame([$audio], $this->linkedMaterialUrls($this->get($article)->assertOk()));
        $this->assertDatabaseCount('studio_article_materials', 1);
    }

    public function test_a_material_from_the_next_page_can_be_attached_to_the_same_article(): void
    {
        $article = $this->registerResource('article');
        $materials = collect(range(1, 31))
            ->map(fn () => app(ResourceCommands::class)->register(['kind' => ResourceKind::Audio->value, 'name' => '収録']));
        $lastMaterial = $materials->last();
        $lastUrl = route('studio.resources.show', $lastMaterial);

        $index = $this->get(route('studio.resources.index'))->assertOk();
        $indexNext = $this->nodeValues($index, '//nav/a[@rel="next"]/@href');
        $this->assertCount(1, $indexNext);
        // 一覧は更新の新しい順なので、最初に登録した記事が次のページに回る。
        $this->get($indexNext[0])->assertOk()->assertSee('href="'.$article.'"', false);

        $firstPage = $this->get($article)->assertOk();
        $this->assertCount(31, $this->nodeValues($firstPage, '//select[@name="material_id"]/option/@value'));
        $nextPage = $this->nodeValues($firstPage, '//section[.//select[@name="material_id"]]//nav/a[@rel="next"]/@href');
        $this->assertCount(1, $nextPage);
        $secondPage = $this->get($nextPage[0])->assertOk()
            ->assertSee('action="'.$this->materialsEndpoint($article).'"', false);
        $this->assertSame(['', (string) $lastMaterial->id], $this->nodeValues($secondPage, '//select[@name="material_id"]/option/@value'));
        $this->attachMaterial($article, $lastUrl);
        $this->assertSame([$lastUrl], $this->linkedMaterialUrls($this->get($article)->assertOk()));

        foreach ($materials->slice(0, 30) as $material) {
            $this->attachMaterial($article, route('studio.resources.show', $material));
        }

        $linked = $this->get($article)->assertOk();
        $this->assertCount(30, $this->linkedMaterialUrls($linked));
        $linkedNext = $this->nodeValues($linked, '//section[.//ul[@id="linked-materials"]]//nav/a[@rel="next"]/@href');
        $this->assertCount(1, $linkedNext);
        $this->assertSame([$lastUrl], $this->linkedMaterialUrls($this->get($linkedNext[0])->assertOk()));
    }

    private function registerResource(string $kind, array $fields = []): string
    {
        return $this->post(route('studio.resources.store'), ['name' => '取材メモ', 'kind' => $kind, ...$fields])
            ->assertRedirect()->assertSessionHasNoErrors()->headers->get('Location');
    }

    private function materialsEndpoint(string $resourceUrl): string
    {
        return route('studio.resources.materials.store', basename($resourceUrl));
    }

    private function attachMaterial(string $article, string $material): void
    {
        $this->post($this->materialsEndpoint($article), ['material_id' => basename($material)])
            ->assertRedirect($article)->assertSessionHasNoErrors();
    }

    private function linkedMaterialUrls(TestResponse $response): array
    {
        return $this->nodeValues($response, '//ul[@id="linked-materials"]/li/a/@href');
    }

    private function nodeValues(TestResponse $response, string $expression): array
    {
        $document = new DOMDocument;
        $document->loadHTML('<?xml encoding="UTF-8">'.$response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $nodes = (new DOMXPath($document))->query($expression);

        return array_map(fn ($node) => $node->nodeValue, iterator_to_array($nodes));
    }
}
