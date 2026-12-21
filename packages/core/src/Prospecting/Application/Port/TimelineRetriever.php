<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Port;

use Prospecter\Core\Prospecting\Application\Timeline\Timeline;
use Prospecter\Core\Prospecting\Domain\Exception\UnknownContact;
use Prospecter\Core\Prospecting\Domain\Exception\UnknownOrganization;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Model\Prospector;

/**
 * Reads the timelines in slices after the cursor (ADR 0049, 0074, 0076, 0079). Past exchanges come most recent first.
 * Upcoming exchanges come soonest first. It does not restore the exchanges (ADR 0088). Each exchange reads as its
 * reader may read it (`ExchangeReading`). It says what still needs redacting (`ExchangeConformity`) and where its
 * contact stands (`ContactPresence`).
 */
interface TimelineRetriever
{
    /**
     * Returns the exchanges with the contact in the reader's account, up to the moment. The timeline names the holder
     * of a contact to attach.
     *
     * @throws UnknownContact when the person is no contact of the reader's account: none of its organizations names them,
     *                        and they wait to be attached in another account or nowhere
     */
    public function ofContact(ContactId $contact, Prospector $reader, \DateTimeImmutable $asOf, ?string $after, int $max): Timeline;

    /**
     * Returns the exchanges kept for the organization, up to the moment. They are with the organization or with its
     * contacts. The timeline counts those still to be redacted.
     *
     * @throws UnknownOrganization
     */
    public function ofOrganization(OrganizationId $organization, Prospector $reader, \DateTimeImmutable $asOf, ?string $after, int $max): Timeline;

    /**
     * Returns the exchanges with the contact in the reader's account, after the moment. The timeline names the holder
     * of a contact to attach.
     *
     * @throws UnknownContact
     */
    public function upcomingWithContact(ContactId $contact, Prospector $reader, \DateTimeImmutable $asOf, ?string $after, int $max): Timeline;

    /**
     * Returns the exchanges kept for the organization, after the moment. They are with the organization or with its
     * contacts. The timeline counts those still to be redacted.
     *
     * @throws UnknownOrganization
     */
    public function upcomingInOrganization(OrganizationId $organization, Prospector $reader, \DateTimeImmutable $asOf, ?string $after, int $max): Timeline;

    /**
     * Returns only the exchanges still to be redacted in the organization's timeline.
     *
     * @throws UnknownOrganization
     */
    public function toRedactIn(OrganizationId $organization, Prospector $reader, ?string $after, int $max): Timeline;
}
