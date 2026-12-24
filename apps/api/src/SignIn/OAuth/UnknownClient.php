<?php

declare(strict_types=1);

namespace App\SignIn\OAuth;

final class UnknownClient extends \RuntimeException
{
    public static function named(string $clientId, string $why): self
    {
        return new self(sprintf('The client "%s" is unknown: %s.', $clientId, $why));
    }
}
