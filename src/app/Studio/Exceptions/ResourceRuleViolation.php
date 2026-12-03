<?php

namespace App\Studio\Exceptions;

use DomainException;

/** Aggregate が業務ルールに反する操作を拒否したことを、入力項目ごとの理由とともに伝える。 */
final class ResourceRuleViolation extends DomainException
{
    /** @param array<string, string> $errors */
    private function __construct(public readonly array $errors)
    {
        parent::__construct(implode(' ', $errors));
    }

    /** @param array<string, string> $errors */
    public static function withErrors(array $errors): self
    {
        return new self($errors);
    }

    public static function on(string $field, string $message): self
    {
        return new self([$field => $message]);
    }
}
