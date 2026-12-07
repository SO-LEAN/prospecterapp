<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\CompareWithDirectory;

/**
 * A field of an organization beside the value the company directory gives it. The field is `corporateName`,
 * `legalForm`, `siret` or `address`, an address on one line without its country. The difference is `none`,
 * `caseOnly` (only by case, accents, spaces or punctuation), `toAdd` or `toReplace`.
 */
final readonly class ComparedField
{
    public function __construct(
        public string $field,
        public ?string $inProspecter,
        public string $inDirectory,
        public string $difference,
    ) {
    }
}
