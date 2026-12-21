<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Model;

/**
 * Where the account stands with an organization, derived from the facts and never entered.
 */
enum ProspectingStatus: string
{
    case NeverContacted = 'neverContacted';
    case Contacted = 'contacted';
    case InConversation = 'inConversation';
    case Client = 'client';

    /**
     * The most advanced status the exchanges justify. Any exchange makes the organization contacted, whatever its
     * status. A conversation puts it in conversation, however long ago it was.
     *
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

    /**
     * An opportunity won with the organization makes it a client, whatever its exchanges.
     */
    public function unlessWon(bool $won): self
    {
        return $won ? self::Client : $this;
    }
}
