<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Exchange\SendingNoted;

interface SendingNotedOutput
{
    /**
     * @param string|null $exchangeId none for a message logged without its reference
     */
    public function present(?string $exchangeId): void;
}
