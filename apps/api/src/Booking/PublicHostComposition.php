<?php

declare(strict_types=1);

namespace App\Booking;

use Prospecter\Core\Accounts\Contract\Service\ViewMembers\KeptMembers;
use Prospecter\Core\Accounts\Contract\Service\ViewMembers\MemberResponse;
use Prospecter\Core\Accounts\Contract\Service\ViewMembers\ViewMembers;
use Prospecter\Core\Accounts\Contract\Service\ViewMembers\ViewMembersService;
use Prospecter\Core\PersonalData\Contract\Service\PresentMembers\KeptMemberPresentations;
use Prospecter\Core\PersonalData\Contract\Service\PresentMembers\MemberPresentationResponse;
use Prospecter\Core\PersonalData\Contract\Service\PresentMembers\PresentMembers;
use Prospecter\Core\PersonalData\Contract\Service\PresentMembers\PresentMembersService;

final readonly class PublicHostComposition
{
    private const string UNKNOWN_HOST_LANGUAGE = 'fr';

    public function __construct(
        private ViewMembersService $viewMembersService,
        private PresentMembersService $presentMembersService,
    ) {
    }

    public function of(string $hostId): PublicHost
    {
        $member = $this->memberOf($hostId);
        if (null === $member) {
            return new PublicHost(null, null, null, null, null, self::UNKNOWN_HOST_LANGUAGE);
        }

        $presentation = $this->presentationOf($member->personId);

        return new PublicHost($presentation?->firstName, $presentation?->lastName, $presentation?->pictureUrl, $member->accountName, $member->accountLogoUrl, $member->language);
    }

    private function memberOf(string $hostId): ?MemberResponse
    {
        $kept = new KeptMembers();
        ($this->viewMembersService)(new ViewMembers([$hostId]), $kept);

        return $kept->members[$hostId] ?? null;
    }

    private function presentationOf(string $personId): ?MemberPresentationResponse
    {
        $kept = new KeptMemberPresentations();
        ($this->presentMembersService)(new PresentMembers([$personId]), $kept);

        return $kept->members[0] ?? null;
    }
}
