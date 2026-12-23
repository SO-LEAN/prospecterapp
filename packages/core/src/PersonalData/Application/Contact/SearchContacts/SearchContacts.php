<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Application\Contact\SearchContacts;

final readonly class SearchContacts
{
    public function __construct(
        public string $readerId,
        public string $query = '',
        public ?string $after = null,
        public int $max = 20,
    ) {
    }
}
