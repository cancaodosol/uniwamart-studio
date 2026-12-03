<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AttachStudioMaterialRequest extends FormRequest
{
    public function rules(): array
    {
        return ['material_id' => ['required', 'integer', 'min:1']];
    }

    public function messages(): array
    {
        return ['material_id' => '登録済みの素材を選んでください。'];
    }
}
