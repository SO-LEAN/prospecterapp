<?php

declare(strict_types=1);

namespace App\SignIn;

/**
 * Another user confirmed the sign-up's email before this one: the sign-up stays unconfirmed. The caller answers as for
 * a confirmed sign-up, so that nobody learns who holds the email (ADR 0262).
 */
final class EmailTakenMeanwhile extends \RuntimeException
{
    public static function by(string $signUp): self
    {
        return new self(sprintf('Another user confirmed the email of sign-up %s first', $signUp));
    }
}
