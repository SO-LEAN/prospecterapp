<?php

declare(strict_types=1);

namespace App\Accounts\Persistence;

use App\Shared\Typed;

/**
 * How many times a sign-up was attempted, in its document. A sign-up written before the attempts were kept had one.
 */
final class AttemptsDocument
{
    private const int BEFORE_THEY_WERE_KEPT = 1;

    /**
     * @param array<string, mixed> $signUp
     */
    public static function restore(array $signUp): int
    {
        return Typed::intOrNull($signUp['attempts'] ?? null) ?? self::BEFORE_THEY_WERE_KEPT;
    }
}
