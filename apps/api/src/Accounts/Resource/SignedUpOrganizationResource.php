<?php

declare(strict_types=1);

namespace App\Accounts\Resource;

/**
 * The organization a person signed up, as they named it.
 */
final readonly class SignedUpOrganizationResource
{
    public function __construct(
        public ?string $corporateName,
        public ?string $form,
    ) {
    }
}
