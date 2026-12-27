<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Model;

enum ProspectingStatus: string
{
    case NeverContacted = 'neverContacted';
    case Contacted = 'contacted';
    case InConversation = 'inConversation';
    case Client = 'client';

    /**
     * @param list<TrackedExchange> $exchanges
     */
    public static function of(array $exchanges): self
    {
        return match (true) {
            array_any($exchanges, static fn (TrackedExchange $exchange): bool => $exchange->isAConversation()) => self::InConversation,
            [] !== $exchanges => self::Contacted,
            default => self::NeverContacted,
        };
    }

    public function unlessWon(bool $won): self
    {
        return $won ? self::Client : $this;
    }
}
