<?php

declare(strict_types=1);

namespace App\Connectors\AntiCorruption;

use Prospecter\Core\Connectors\Domain\Port\MemberFirstNames;
use Prospecter\Core\PersonalData\Contract\Service\PresentMembers\KeptMemberPresentations;
use Prospecter\Core\PersonalData\Contract\Service\PresentMembers\PresentMembers;
use Prospecter\Core\PersonalData\Contract\Service\PresentMembers\PresentMembersService;

/**
 * Anticorruption layer (ADR 0045, 0089, 0175, 0223).
 */
final readonly class PersonalDataMemberFirstNames implements MemberFirstNames
{
    public function __construct(private PresentMembersService $presentMembersService)
    {
    }

    public function firstNameOf(string $personId): ?string
    {
        $kept = new KeptMemberPresentations();
        ($this->presentMembersService)(new PresentMembers([$personId]), $kept);

        return $kept->members[0]->firstName ?? null;
    }
}
