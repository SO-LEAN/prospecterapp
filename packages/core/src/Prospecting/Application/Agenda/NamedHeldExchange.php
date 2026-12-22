<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Agenda;

use Prospecter\Core\Prospecting\Application\Agenda\ViewHeldExchanges\HeldExchange;
use Prospecter\Core\Prospecting\Contract\Service\ViewHeldExchanges\HeldExchangeResponse;
use Prospecter\Core\Prospecting\Domain\Model\Exchange;

/**
 * An exchange with a contact to attach is kept for no organization until the contact is attached (ADR 0146).
 */
final readonly class NamedHeldExchange
{
    /**
     * @param array<string, string> $organizations the names of the known organizations that still keep it, by id, in
     *                                             the order it is kept for them
     */
    public function __construct(public HeldExchange $exchange, public array $organizations)
    {
    }

    public function isStillKept(): bool
    {
        return [] !== $this->organizations || Exchange::isWithAContactToAttach(null !== $this->exchange->contactId, [] !== $this->exchange->organizationIds);
    }

    /**
     * Gives the exchange in Prospecting's published language (ADR 0127), named by the first organization that keeps it.
     */
    public function published(): HeldExchangeResponse
    {
        $organizationId = array_key_first($this->organizations);

        return new HeldExchangeResponse(
            $this->exchange->id,
            $this->exchange->holderId,
            $this->exchange->status,
            $this->exchange->channel,
            $this->exchange->startsAt,
            $this->exchange->durationInMinutes,
            $this->exchange->place,
            $this->exchange->link,
            $this->exchange->linkRequested,
            $this->exchange->contactId,
            null === $organizationId ? null : (string) $organizationId,
            null === $organizationId ? null : $this->organizations[$organizationId],
            $this->exchange->bookedByLink,
            array_map(strval(...), array_keys($this->organizations)),
        );
    }
}
