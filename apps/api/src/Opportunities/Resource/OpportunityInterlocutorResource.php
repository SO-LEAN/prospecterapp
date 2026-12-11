<?php

declare(strict_types=1);

namespace App\Opportunities\Resource;

use App\PersonalData\Resource\PersonNameResource;

/** The contact an opportunity deals with, named by PersonalData. */
final readonly class OpportunityInterlocutorResource
{
    public function __construct(
        public string $id,
        public PersonNameResource $name,
    ) {
    }
}
