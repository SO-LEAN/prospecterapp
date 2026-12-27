<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Model;

final readonly class ExchangeSituation
{
    public function __construct(
        public int $attachments,
        public bool $awaitsRedaction,
        public ExchangeStatus $status,
        public bool $due,
        public bool $heldByTheMember,
        public Channel $channel,
        public bool $formerMomentToCome = false,
    ) {
    }
}
