<?php

namespace App\Http\Requests;

use App\Studio\ResourceKind;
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
        ];
    }
}
