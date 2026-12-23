<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Model;

use Prospecter\Core\Prospecting\Domain\Exception\ChannelNotMissed;

final readonly class Noting
{
    private function __construct(
        public ExchangeFacts $facts,
        public ExchangeStatus $outcome,
        private MessageReference $reference,
        public ?ImportedEmail $importedFrom = null,
    ) {
    }

    public static function of(ExchangeFacts $facts, ExchangeStatus $outcome, ?MessageReference $reference = null): self
    {
        return new self($facts, $outcome, $reference ?? MessageReference::none());
    }

    public static function imported(ExchangeFacts $facts, ImportedEmail $email): self
    {
        return new self($facts, ExchangeStatus::Done, MessageReference::none(), $email);
    }

    /**
     * @throws ChannelNotMissed
     */
    public function ensureMissable(): void
    {
        $this->facts->ensureMissable($this->outcome);
    }

    public function fingerprintWith(ContactId|OrganizationId $correspondent): ExchangeFingerprint
    {
        if (null !== $this->importedFrom) {
            return ExchangeFingerprint::ofEmail($this->importedFrom->identity, $correspondent);
        }

        return $this->reference->fingerprintOf($this->facts, $correspondent);
    }
}
