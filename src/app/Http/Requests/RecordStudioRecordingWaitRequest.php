<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RecordStudioRecordingWaitRequest extends FormRequest
{
    public function rules(): array
    {
        return ['waiting' => ['required', 'boolean']];
    }

    public function messages(): array
    {
        return ['waiting' => '収録待ちの設定か解除を指定してください。'];
    }
}
