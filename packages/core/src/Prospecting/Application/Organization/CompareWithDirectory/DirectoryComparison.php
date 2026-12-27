<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\CompareWithDirectory;

use Prospecter\Core\Prospecting\Application\Organization\SearchEstablishments\FoundEstablishment;

final readonly class DirectoryComparison
{
    /**
     * @param list<ComparedField> $fields in the order of the organization's sheet
     */
    public function __construct(
        public FoundEstablishment $establishment,
        public array $fields,
    ) {
    }
}
