<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Member\ViewMembers;

use Prospecter\Core\Accounts\Application\Port\MemberRetriever;
use Prospecter\Core\Accounts\Contract\Service\ViewMembers\ViewMembers;
use Prospecter\Core\Accounts\Contract\Service\ViewMembers\ViewMembersOutput;
use Prospecter\Core\Accounts\Contract\Service\ViewMembers\ViewMembersService;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

final readonly class ViewMembersHandler implements QueryHandler, ViewMembersService
{
    public function __construct(private MemberRetriever $memberRetriever)
    {
    }

    public function __invoke(ViewMembers $query, ViewMembersOutput $output): void
    {
        $output->present($this->memberRetriever->ofIds(array_map(static fn (string $id): MemberId => new MemberId($id), $query->memberIds)));
    }
}
