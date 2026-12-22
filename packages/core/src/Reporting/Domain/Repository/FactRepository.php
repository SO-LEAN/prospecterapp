<?php

declare(strict_types=1);

namespace Prospecter\Core\Reporting\Domain\Repository;

use Prospecter\Core\Reporting\Domain\Model\Fact;
use Prospecter\Core\Reporting\Domain\Model\FiguresChange;

interface FactRepository
{
    public function find(int $version, Fact $about): ?Fact;

    /**
     * Refused when the version no longer keeps $replaced: the change was computed from it.
     */
    public function record(int $version, Fact $fact, ?Fact $replaced, FiguresChange $change): void;
}
