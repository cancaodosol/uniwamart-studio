<?php

namespace App\Http\Requests;

use App\Studio\ResourceKind;
use App\Studio\ResourceProgress;
use App\Studio\StudioResourceAggregate;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveStudioResourceRequest extends FormRequest
{
    public function rules(): array
    {
        // 新しく登録できるのは原稿以外。編集では登録済みの種類（廃止前の原稿を含む）を照合に使う。
        $kind = $this->isMethod('PATCH')
            ? ['sometimes', 'required', Rule::enum(ResourceKind::class)]
            : ['required', Rule::enum(ResourceKind::class)->only(ResourceKind::registrable())];

        return [
            'kind' => $kind,
            // 登録時は必須。編集時は省略できるが、送った場合は空にできない。
            'name' => [
                ...($this->isMethod('PATCH') ? ['sometimes'] : []),
                'required', 'string', 'max:'.StudioResourceAggregate::NAME_MAX_LENGTH,
            ],
            'url' => ['nullable', 'string', 'url:http,https'],
            // 空欄は所属なし。プロジェクトが存在するかは ResourceCommands で確かめる。
            'project_id' => ['nullable', 'integer'],
            'manuscript_url' => ['nullable', 'string', 'url:http,https'],
            'summary' => ['nullable', 'string'],
            // 進捗は登録時だけ受け取り、登録後は詳細画面の進捗フォームで記録する。
            'progress' => $this->isMethod('PATCH')
                ? ['prohibited']
                : ['nullable', Rule::enum(ResourceProgress::class)],
        ];
    }

    public function messages(): array
    {
        return [
            'kind.required' => '種類を選んでください。',
            'kind.enum' => '選択できる種類を指定してください。',
            'name.required' => '名前を入力してください。',
            'name.string' => '名前は文字で入力してください。',
            'name.max' => '名前は:max文字以内で入力してください。',
            'url.string' => 'URL を入力してください。',
            'url.url' => 'http または https で始まる URL を入力してください。',
            'project_id.integer' => '選択できるプロジェクトを指定してください。',
            'manuscript_url.string' => '原稿 URL を入力してください。',
            'manuscript_url.url' => 'http または https で始まる URL を入力してください。',
            'summary.string' => '概要文は文字で入力してください。',
            'progress.enum' => '選択できる進捗を指定してください。',
            'progress.prohibited' => '進捗は詳細画面の進捗フォームから記録してください。',
        ];
    }
}
