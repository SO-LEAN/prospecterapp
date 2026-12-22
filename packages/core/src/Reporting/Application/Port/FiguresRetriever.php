<?php

declare(strict_types=1);

namespace Prospecter\Core\Reporting\Application\Port;

use Prospecter\Core\Reporting\Application\ViewFigures\FiguresResponse;
use Prospecter\Core\Reporting\Domain\Model\Month;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

interface FiguresRetriever
{
    public function of(int $version, AccountId $accountId, Month $month): FiguresResponse;
}
