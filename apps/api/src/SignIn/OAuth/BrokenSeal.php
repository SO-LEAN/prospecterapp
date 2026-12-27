<?php

declare(strict_types=1);

namespace App\SignIn\OAuth;

final class BrokenSeal extends \RuntimeException
{
    public static function given(): self
    {
        return new self('The seal does not open.');
    }
}
