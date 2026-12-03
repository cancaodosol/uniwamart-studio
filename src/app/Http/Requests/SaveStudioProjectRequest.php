<?php

namespace App\Http\Requests;

use App\Studio\StudioProjectAggregate;
use Illuminate\Foundation\Http\FormRequest;

/** プロジェクトの名前と概要。前後の空白の除去と空白だけの名前の拒否は Aggregate でも行う。 */
class SaveStudioProjectRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:'.StudioProjectAggregate::NAME_MAX_LENGTH],
            'summary' => ['nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => '名前を入力してください。',
            'name.string' => '名前は文字で入力してください。',
            'name.max' => '名前は:max文字以内で入力してください。',
            'summary.string' => '概要は文字で入力してください。',
        ];
    }
}
