<?php

declare(strict_types=1);

namespace App\Shared;

use Symfony\Component\Uid\Uuid;

final readonly class Identities
{
    public function next(): string
    {
        return Uuid::v7()->toRfc4122();
    }
}
