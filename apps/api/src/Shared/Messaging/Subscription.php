<?php

declare(strict_types=1);

namespace App\Shared\Messaging;

final readonly class Subscription
{
    public function __construct(public string $name, public string $context, public bool $inbox)
    {
    }
}
