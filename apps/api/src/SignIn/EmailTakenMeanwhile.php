<?php

declare(strict_types=1);

namespace App\SignIn;

/**
 * It is answered as a confirmed sign-up, so that nobody learns who holds the email (ADR 0262).
 */
final class EmailTakenMeanwhile extends \RuntimeException
{
    public static function by(string $signUp): self
    {
        return new self(sprintf('Another user confirmed the email of sign-up %s first', $signUp));
    }
}
