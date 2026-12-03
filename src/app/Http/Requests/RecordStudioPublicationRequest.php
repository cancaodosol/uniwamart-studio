<?php

namespace App\Http\Requests;

use App\Studio\PublicationMedium;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * 公開予定日・公開実績日と、媒体ごとの「公開先にする」選択と任意の URL を受け取る。
 * destinations[媒体][selected] が付いた媒体だけを公開先として記録する。
 */
class RecordStudioPublicationRequest extends FormRequest
{
    public function rules(): array
    {
        $media = array_column(PublicationMedium::cases(), 'value');

        return [
            'planned_on' => ['nullable', 'date_format:Y-m-d'],
            'published_on' => ['nullable', 'date_format:Y-m-d'],
            'destinations' => ['nullable', 'array:'.implode(',', $media)],
            'destinations.*' => ['array:selected,url'],
            'destinations.*.selected' => ['nullable', 'boolean'],
            'destinations.*.url' => ['nullable', 'string', 'url:http,https'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            foreach ((array) $this->input('destinations', []) as $medium => $destination) {
                if (is_array($destination) && ! $this->boolean("destinations.$medium.selected") && filled($destination['url'] ?? null)) {
                    $validator->errors()->add("destinations.$medium.url", '公開先 URL を入力した媒体は公開先として選んでください。');
                }
            }
        }];
    }

    public function messages(): array
    {
        return [
            'planned_on.date_format' => '公開予定日は日付で入力してください。',
            'published_on.date_format' => '公開日は日付で入力してください。',
            'destinations.array' => '選択できる公開先の媒体を指定してください。',
            'destinations.*.array' => '選択できる公開先の媒体を指定してください。',
            'destinations.*.url.string' => '公開先 URL を入力してください。',
            'destinations.*.url.url' => 'http または https で始まる公開先 URL を入力してください。',
        ];
    }

    /** @return array<string, ?string> 媒体の値 => 公開先 URL */
    public function destinations(): array
    {
        $destinations = [];

        foreach ($this->validated('destinations') ?? [] as $medium => $destination) {
            if (filter_var($destination['selected'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
                $destinations[$medium] = $destination['url'] ?? null;
            }
        }

        return $destinations;
    }
}
