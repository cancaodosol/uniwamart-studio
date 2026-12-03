<?php

namespace App\Http\Requests;

use App\Studio\ResourceProgress;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RecordStudioProgressRequest extends FormRequest
{
    public function rules(): array
    {
        return ['progress' => ['required', Rule::enum(ResourceProgress::class)]];
    }

    public function messages(): array
    {
        return [
            'progress.required' => '進捗を選んでください。',
            'progress.enum' => '選択できる進捗を指定してください。',
        ];
    }

    public function progress(): ResourceProgress
    {
        return ResourceProgress::from($this->validated('progress'));
    }
}
