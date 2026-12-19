<?php

declare(strict_types=1);

namespace App\Contacts\Resource;

use App\PersonalData\Resource\PersonNameResource;
use OpenApi\Attributes as OA;

/**
 * A colleague a contact to attach may be transferred to, named as the holder reads their profile.
 */
final readonly class ColleagueResource
{
    public function __construct(
        #[OA\Property(description: 'Their member id, which the transfer names')]
        public string $id,
        public PersonNameResource $name,
        #[OA\Property(description: 'Their profile\'s email')]
        public ?string $email,
    ) {
    }
}
