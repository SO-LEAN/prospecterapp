<?php

declare(strict_types=1);

namespace App\Contacts\Resource;

use App\PersonalData\Resource\PersonNameResource;
use OpenApi\Attributes as OA;

/**
 * The member who holds a contact to attach: until the contact is attached, only they deal with them (ADR 0146).
 */
final readonly class HolderResource
{
    public function __construct(
        public PersonNameResource $name,
        #[OA\Property(description: 'Their email, which names them while their profile has no name')]
        public ?string $email,
    ) {
    }
}
