<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Rule;

use Prospecter\Core\Prospecting\Domain\Model\OrganizationIntent;

final class OrganizationPossibilities
{
    /**
     * @return list<OrganizationIntent>
     */
    #[\NoDiscard]
    public static function given(bool $hasLogo, bool $hasHolding, bool $hasContacts, bool $hasPossibleDuplicates): array
    {
        return array_values(array_filter(OrganizationIntent::cases(), static fn (OrganizationIntent $intent): bool => match ($intent) {
            OrganizationIntent::RemoveLogo => $hasLogo,
            OrganizationIntent::DetachFromHolding => $hasHolding,
            OrganizationIntent::RemoveContact => $hasContacts,
            OrganizationIntent::DismissPossibleDuplicate => $hasPossibleDuplicates,
            default => true,
        }));
    }
}
