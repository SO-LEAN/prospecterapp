<?php

declare(strict_types=1);

namespace App\Accounts\Resource;

final readonly class SignedUpOrganizationResource
{
    public function __construct(
        public ?string $corporateName,
        public ?string $form,
    ) {
    }
}
