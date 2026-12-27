<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Service\ViewHeldExchanges;

interface ViewHeldExchangesService
{
    public function __invoke(ViewHeldExchanges $query, ViewHeldExchangesOutput $output): void;
}
