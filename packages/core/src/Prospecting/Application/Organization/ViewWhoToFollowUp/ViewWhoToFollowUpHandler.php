<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\ViewWhoToFollowUp;

use Prospecter\Core\Prospecting\Application\Port\AccountFollowUpsRetriever;
use Prospecter\Core\Prospecting\Domain\Port\Prospectors;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

final readonly class ViewWhoToFollowUpHandler implements QueryHandler
{
    public function __construct(private AccountFollowUpsRetriever $accountFollowUps, private Prospectors $prospectors)
    {
    }

    public function __invoke(ViewWhoToFollowUp $query, ViewWhoToFollowUpOutput $output): void
    {
        $output->present($this->accountFollowUps->of($this->prospectors->prospectorFrom(new MemberId($query->prospectorId))->accountId));
    }
}
