<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Port;

use Prospecter\Core\Accounts\Contract\Service\ViewMembers\MemberResponse;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

interface MemberRetriever
{
    /**
     * @param list<MemberId> $ids
     *
     * @return array<string, MemberResponse> the members found among these ids, by id
     */
    public function ofIds(array $ids): array;
}
