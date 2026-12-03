<?php

namespace App\Studio;

use App\Studio\Exceptions\ResourceRuleViolation;

/** プロジェクトと Resource のコメント本文の規則。必須・複数行可・前後の空白を除いて上限まで。 */
final class CommentBody
{
    public const MAX_LENGTH = 5000;

    public static function guard(string $body): string
    {
        $body = trim($body);

        if ($body === '') {
            throw ResourceRuleViolation::on('body', 'コメントを入力してください。');
        }

        if (mb_strlen($body) > self::MAX_LENGTH) {
            throw ResourceRuleViolation::on('body', 'コメントは'.self::MAX_LENGTH.'文字以内で入力してください。');
        }

        return $body;
    }
}
