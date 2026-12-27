<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Member\ViewMyTeam;

use Prospecter\Core\Accounts\Application\Port\MyTeamRetriever;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

final readonly class ViewMyTeamHandler implements QueryHandler
{
    public function __construct(private MyTeamRetriever $myTeamRetriever)
    {
    }

    public function __invoke(ViewMyTeam $query, ViewMyTeamOutput $output): void
    {
        $output->present($this->myTeamRetriever->of(new MemberId($query->memberId)));
    }
}
