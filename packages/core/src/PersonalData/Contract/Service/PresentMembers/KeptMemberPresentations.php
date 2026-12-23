<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Contract\Service\PresentMembers;

final class KeptMemberPresentations implements PresentMembersOutput
{
    /**
     * @var list<MemberPresentationResponse>
     */
    public private(set) array $members = [];

    public function present(array $members): void
    {
        $this->members = $members;
    }
}
