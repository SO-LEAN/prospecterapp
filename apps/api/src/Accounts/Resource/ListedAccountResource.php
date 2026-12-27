<?php

declare(strict_types=1);

namespace App\Accounts\Resource;

final readonly class ListedAccountResource
{
    public function __construct(
        public string $id,
        public ?string $corporateName,
    ) {
    }
}
