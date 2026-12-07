<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\CompareWithDirectory;

use Prospecter\Core\Prospecting\Application\Organization\SearchEstablishments\FoundEstablishment;

/**
 * An organization compared with an establishment of the company directory. The establishment comes with its
 * address's parts, so that a client takes them as they are.
 */
final readonly class DirectoryComparison
{
    /**
     * @param list<ComparedField> $fields the fields the directory gives, in the order of the organization's sheet
     */
    public function __construct(
        public FoundEstablishment $establishment,
        public array $fields,
    ) {
    }
}
