<?php

namespace App\Http\Requests;

use App\Studio\ResourceKind;
use App\Studio\ResourceProgress;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveStudioResourceRequest extends FormRequest
{
    public function rules(): array
    {
        $kind = ['required', Rule::enum(ResourceKind::class)];

        if ($this->isMethod('PATCH')) {
            array_unshift($kind, 'sometimes');
        }

        return [
            'kind' => $kind,
            'url' => ['nullable', 'string', 'url:http,https'],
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
            'url.string' => 'URL を入力してください。',
            'url.url' => 'http または https で始まる URL を入力してください。',
            'summary.string' => '概要文は文字で入力してください。',
            'progress.enum' => '選択できる進捗を指定してください。',
            'progress.prohibited' => '進捗は詳細画面の進捗フォームから記録してください。',
        ];
    }
}
