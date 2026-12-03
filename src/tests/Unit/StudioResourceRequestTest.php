<?php

namespace Tests\Unit;

use App\Http\Requests\AttachStudioMaterialRequest;
use App\Http\Requests\SaveStudioResourceRequest;
use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use Illuminate\Validation\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class StudioResourceRequestTest extends TestCase
{
    #[DataProvider('resourceSubmissions')]
    public function test_resource_request_validates_the_input_shape(string $method, array $input, array $errors): void
    {
        $request = SaveStudioResourceRequest::create('/studio/resources', $method, $input);
        $validator = new Validator(new Translator(new ArrayLoader, 'ja'), $input, $request->rules(), $request->messages());

        $this->assertSame($errors, array_keys($validator->errors()->messages()));

        if ($errors === []) {
            $this->assertSame($input, $validator->validated());
        }
    }

    public static function resourceSubmissions(): array
    {
        return [
            'create requires a kind and a name' => ['POST', [], ['kind', 'name']],
            'create accepts a name' => ['POST', ['kind' => 'audio', 'name' => '第1回 収録'], []],
            'update may rename' => ['PATCH', ['name' => '新しい名前'], []],
            'update rejects a blank name' => ['PATCH', ['name' => null], ['name']],
            'name has a maximum length' => ['POST', ['kind' => 'audio', 'name' => str_repeat('あ', 256)], ['name']],
            'update may omit kind' => ['PATCH', ['summary' => '取材の概要'], []],
            'update rejects a blank kind' => ['PATCH', ['kind' => null], ['kind']],
            'nullable fields are passed through' => ['PATCH', ['url' => null, 'summary' => null], []],
            'only HTTP links are accepted' => ['POST', ['kind' => 'photo', 'name' => '撮影', 'url' => 'ftp://example.org/photo'], ['url']],
            'arrays are not accepted as field values' => ['PATCH', ['url' => ['bad'], 'summary' => ['bad']], ['url', 'summary']],
        ];
    }

    public function test_attachment_request_accepts_only_a_positive_integer_identifier(): void
    {
        foreach (['17' => [], '0' => ['material_id'], '-1' => ['material_id'], 'abc' => ['material_id']] as $id => $errors) {
            $input = ['material_id' => (string) $id];
            $request = AttachStudioMaterialRequest::create('/studio/resources/1/materials', 'POST', $input);
            $validator = new Validator(new Translator(new ArrayLoader, 'ja'), $input, $request->rules(), $request->messages());

            $this->assertSame($errors, array_keys($validator->errors()->messages()));
        }
    }
}
