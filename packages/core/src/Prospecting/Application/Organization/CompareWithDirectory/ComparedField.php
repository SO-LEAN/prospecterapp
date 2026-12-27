<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\CompareWithDirectory;

final readonly class ComparedField
{
    /**
     * @param string $field      `corporateName`, `legalForm`, `siret` or `address`, an address on one line without its
     *                           country
     * @param string $difference `none`, `caseOnly` (only by case, accents, spaces or punctuation), `toAdd` or
     *                           `toReplace`
     */
    public function __construct(
        public string $field,
        public ?string $inProspecter,
        public string $inDirectory,
        public string $difference,
    ) {
    }
}
