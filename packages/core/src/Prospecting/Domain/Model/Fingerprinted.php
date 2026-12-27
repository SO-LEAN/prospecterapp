<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Model;

final readonly class Fingerprinted
{
    public function __construct(
        public ExchangeId $exchange,
        public ?Erasure $erasure = null,
    ) {
    }
}
