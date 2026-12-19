<?php

declare(strict_types=1);

namespace App\SignIn;

/**
 * Cognito refuses a code it emailed: a wrong one, or one that expired. A sign-up it does not know gets the same answer
 * as a wrong code.
 */
final class CodeRefused extends \DomainException
{
    private function __construct(string $message, public readonly string $reason)
    {
        parent::__construct($message);
    }

    public static function mismatch(): self
    {
        return new self('This code is not the one sent', 'codeMismatch');
    }

    /**
     * The member asks for another code by asking again to change their email.
     */
    public static function expiredEmailCode(): self
    {
        return new self('This code expired', 'emailCodeExpired');
    }

    public static function expired(): self
    {
        return new self('This code expired', 'codeExpired');
    }
}
