<?php

declare(strict_types=1);

namespace App\Opportunities\Resource;

use App\PersonalData\Resource\PersonNameResource;

final readonly class OpportunityInterlocutorResource
{
    public function __construct(
        public string $id,
        public PersonNameResource $name,
    ) {
    }
}
