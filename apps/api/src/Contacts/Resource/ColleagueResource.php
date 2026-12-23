<?php

declare(strict_types=1);

namespace App\Contacts\Resource;

use App\PersonalData\Resource\PersonNameResource;
use OpenApi\Attributes as OA;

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
