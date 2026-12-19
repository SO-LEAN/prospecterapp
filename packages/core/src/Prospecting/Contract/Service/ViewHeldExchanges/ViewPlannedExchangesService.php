<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Service\ViewHeldExchanges;

/**
 * A service Prospecting offers the other contexts (ADR 0045, 0089, 0133). It gives the exchanges a holder still has
 * planned, soonest first, in the published language of `ViewHeldExchanges`. It refuses nothing. A holder of another
 * account holds none there.
 */
interface ViewPlannedExchangesService
{
    public function __invoke(ViewPlannedExchanges $query, ViewHeldExchangesOutput $output): void;
}
