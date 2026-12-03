<?php

namespace App\Http\Requests;

use App\Models\StudioResource;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/** 音声 Resource には音声ファイル、写真 Resource には写真だけを、形式と容量を確かめて受け取る。 */
class AttachStudioFilesRequest extends FormRequest
{
    public function rules(): array
    {
        $type = $this->resource()->kind->fileType();
        $file = ['required', 'file'];

        if ($type !== null) {
            $file = [
                ...$file,
                'extensions:'.implode(',', $type->extensions()),
                'mimetypes:'.implode(',', $type->mimeTypes()),
                'max:'.$type->maxKilobytes(),
            ];
        }

        return [
            'files' => ['required', 'array', 'min:1', 'max:50'],
            'files.*' => $file,
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            $kind = $this->resource()->kind;

            if ($kind->fileType() === null) {
                $validator->errors()->add('files', $kind->label().'にはファイルを保存できません。');
            }
        }];
    }

    public function messages(): array
    {
        $type = $this->resource()->kind->fileType();
        $unsupported = ':attribute は保存できません。'.($type === null ? '' : '対応形式は '.$type->description().' です。');

        return [
            'files.required' => '保存するファイルを選んでください。',
            'files.array' => '保存するファイルを選んでください。',
            'files.min' => '保存するファイルを選んでください。',
            'files.max' => '一度に保存できるのは :max 件までです。',
            'files.*.required' => ':attribute を選んでください。',
            'files.*.file' => ':attribute をアップロードできませんでした。',
            'files.*.uploaded' => ':attribute をアップロードできませんでした。',
            'files.*.extensions' => $unsupported,
            'files.*.mimetypes' => $unsupported,
            'files.*.max' => $unsupported,
        ];
    }

    public function attributes(): array
    {
        $names = [];

        foreach ((array) $this->file('files', []) as $index => $file) {
            $names["files.$index"] = is_object($file) ? '「'.$file->getClientOriginalName().'」' : 'ファイル';
        }

        return $names;
    }

    private function resource(): StudioResource
    {
        return $this->route('resource');
    }
}
