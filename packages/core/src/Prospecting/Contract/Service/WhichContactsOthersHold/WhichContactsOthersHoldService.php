<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Service\WhichContactsOthersHold;

interface WhichContactsOthersHoldService
{
    public function __invoke(WhichContactsOthersHold $query, WhichContactsOthersHoldOutput $output): void;
}
