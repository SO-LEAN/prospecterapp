<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Service\WhichContactsOthersHold;

final class KeptHolders implements WhichContactsOthersHoldOutput
{
    /**
     * @var array<string, string>
     */
    public private(set) array $holders = [];

    public function present(array $holders): void
    {
        $this->holders = $holders;
    }
}
