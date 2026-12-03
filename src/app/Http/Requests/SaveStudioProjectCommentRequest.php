<?php

namespace App\Http\Requests;

use App\Studio\StudioProjectAggregate;
use Illuminate\Foundation\Http\FormRequest;

/** コメントの本文。必須・複数行可。前後の空白は除いてから長さを数える。 */
class SaveStudioProjectCommentRequest extends FormRequest
{
    public function rules(): array
    {
        return ['body' => ['required', 'string', 'max:'.StudioProjectAggregate::COMMENT_MAX_LENGTH]];
    }

    public function messages(): array
    {
        return [
            'body.required' => 'コメントを入力してください。',
            'body.string' => 'コメントは文字で入力してください。',
            'body.max' => 'コメントは:max文字以内で入力してください。',
        ];
    }
}
