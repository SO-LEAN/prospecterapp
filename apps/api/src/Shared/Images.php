<?php

declare(strict_types=1);

namespace App\Shared;

use Symfony\Component\Validator\Constraints as Assert;

final class Images
{
    /** 2 MB, as the constraint counts them. */
    public const int LARGEST_BYTES = 2_000_000;

    public const array TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    public static function constraint(): Assert\Image
    {
        return new Assert\Image(maxSize: self::LARGEST_BYTES, mimeTypes: self::TYPES);
    }
}
