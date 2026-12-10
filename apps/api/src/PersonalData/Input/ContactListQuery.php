<?php

declare(strict_types=1);

namespace App\PersonalData\Input;

use OpenApi\Attributes as OA;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class ContactListQuery
{
    public function __construct(
        #[Assert\Length(max: 100)]
        public string $q = '',
        #[Assert\Length(max: 200)]
        public ?string $after = null,
        #[OA\Property(description: 'Leaves out the contacts that wait for a colleague to attach them. Only that colleague deals with them until then (ADR 0146)')]
        public bool $withoutOthersContacts = false,
    ) {
    }
}
