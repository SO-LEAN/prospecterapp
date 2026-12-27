<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Agenda\ViewWorkInProgress;

use Prospecter\Core\Prospecting\Application\Port\WorkInProgressRetriever;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

final readonly class ViewWorkInProgressHandler implements QueryHandler
{
    public function __construct(private WorkInProgressRetriever $workInProgressRetriever)
    {
    }

    public function __invoke(ViewWorkInProgress $query, ViewWorkInProgressOutput $output): void
    {
        $output->present($this->workInProgressRetriever->of(new AccountId($query->accountId), new MemberId($query->memberId), $query->at));
    }
}
