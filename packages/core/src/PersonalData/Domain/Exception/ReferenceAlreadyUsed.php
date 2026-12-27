<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Domain\Exception;

use Prospecter\Core\PersonalData\Domain\Model\Person;
use Prospecter\Core\SharedKernel\Domain\Exception\BusinessRuleViolation;

final class ReferenceAlreadyUsed extends BusinessRuleViolation
{
    /**
     * Naming the holder reveals nothing: the member reads every contact's name in their account (ADR 0129).
     */
    public static function heldBy(Person $holder): self
    {
        $name = trim(sprintf('%s %s', $holder->name()->firstName, $holder->name()->lastName));

        return self::because(sprintf('%s already has this link', $name), 'links', context: ['holder' => $name, 'holderId' => $holder->id()->value]);
    }
}
