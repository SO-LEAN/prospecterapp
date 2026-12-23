<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Contract\Service\ViewMembers;

final class KeptMembers implements ViewMembersOutput
{
    /**
     * @var array<string, MemberResponse>
     */
    public private(set) array $members = [];

    /**
     * @param array<string, MemberResponse> $members
     */
    public function present(array $members): void
    {
        $this->members = $members;
    }
}
