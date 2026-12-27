<?php

declare(strict_types=1);

namespace App\Shared\Messaging;

final readonly class Cause
{
    public function __construct(public string $correlationId, public ?string $causationId, public int $depth)
    {
    }

    public static function ofACommand(string $correlationId): self
    {
        return new self($correlationId, null, 0);
    }
}
