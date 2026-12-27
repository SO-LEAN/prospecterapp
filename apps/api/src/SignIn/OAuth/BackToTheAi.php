<?php

declare(strict_types=1);

namespace App\SignIn\OAuth;

final readonly class BackToTheAi
{
    /**
     * @param array<string, string> $parameters
     */
    public static function at(string $redirectUri, array $parameters): string
    {
        return $redirectUri.(str_contains($redirectUri, '?') ? '&' : '?').http_build_query($parameters);
    }
}
