<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Domain\Model;

use Prospecter\Core\Sales\Domain\Exception\OpportunityWithoutName;

final readonly class OpportunityName
{
    private function __construct(public string $value)
    {
    }

    /**
     * @throws OpportunityWithoutName
     */
    public static function of(string $typed): self
    {
        $name = trim($typed);

        return '' === $name ? throw OpportunityWithoutName::because('An opportunity needs a name', 'name') : new self($name);
    }
}
