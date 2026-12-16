<?php

declare(strict_types=1);

namespace App\Accounts\Resource;

/**
 * An account that a sign-up may be attached to.
 */
final readonly class ListedAccountResource
{
    public function __construct(
        public string $id,
        public ?string $corporateName,
    ) {
    }
}
