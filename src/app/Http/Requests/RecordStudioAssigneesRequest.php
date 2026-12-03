<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** 一つの工程の依頼先を、1 行に 1 件の名前で受け取る。空欄は依頼先なしとして記録する。 */
class RecordStudioAssigneesRequest extends FormRequest
{
    public function rules(): array
    {
        return ['assignees' => ['nullable', 'string', 'max:10000']];
    }

    public function messages(): array
    {
        return [
            'assignees.string' => '依頼先は文字で入力してください。',
            'assignees.max' => '依頼先が長すぎます。',
        ];
    }

    /** @return list<string> */
    public function assignees(): array
    {
        return preg_split('/\R/u', (string) $this->validated('assignees'), -1, PREG_SPLIT_NO_EMPTY);
    }
}
