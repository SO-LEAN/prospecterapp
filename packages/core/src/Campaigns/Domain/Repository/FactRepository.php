<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Domain\Repository;

use Prospecter\Core\Campaigns\Domain\Model\Fact;

/** The contacts' tags are derived from these facts (ADR 0141). */
interface FactRepository
{
    public function find(Fact $about): ?Fact;

    /** Refused when the kept fact is no longer the one find() returned. */
    public function record(Fact $fact, ?Fact $replaced): void;
}
