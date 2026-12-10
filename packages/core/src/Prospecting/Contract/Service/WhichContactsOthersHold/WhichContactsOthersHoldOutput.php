<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Service\WhichContactsOthersHold;

interface WhichContactsOthersHoldOutput
{
    /**
     * @param array<string, string> $holders the holder's member id, by person id. A person attached, unknown, or held
     *                                       by the asker is absent
     */
    public function present(array $holders): void;
}
