<?php

namespace App\Http\Requests;

use App\Studio\PublicationMedium;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** 公開予定日・公開実績日と、公開先 1 つ（媒体と任意の URL）を受け取る。媒体を選ばずに URL だけは記録できない。 */
class RecordStudioPublicationRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'planned_on' => ['nullable', 'date_format:Y-m-d'],
            'published_on' => ['nullable', 'date_format:Y-m-d'],
            'publication_medium' => ['nullable', Rule::enum(PublicationMedium::class)],
            'publication_url' => ['nullable', 'string', 'url:http,https', 'prohibited_if:publication_medium,null'],
        ];
    }

    public function messages(): array
    {
        return [
            'planned_on.date_format' => '公開予定日は日付で入力してください。',
            'published_on.date_format' => '公開日は日付で入力してください。',
            'publication_medium.enum' => '選択できる公開先を指定してください。',
            'publication_url.string' => '公開先 URL を入力してください。',
            'publication_url.url' => 'http または https で始まる公開先 URL を入力してください。',
            'publication_url.prohibited_if' => '公開先 URL を入力したときは、公開先を選んでください。',
        ];
    }

    public function medium(): ?PublicationMedium
    {
        return PublicationMedium::tryFrom((string) $this->validated('publication_medium'));
    }
}
