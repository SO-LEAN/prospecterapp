<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Service\ViewHeldExchanges;

/**
 * Soonest first.
 */
interface ViewPlannedExchangesService
{
    public function __invoke(ViewPlannedExchanges $query, ViewHeldExchangesOutput $output): void;
}
