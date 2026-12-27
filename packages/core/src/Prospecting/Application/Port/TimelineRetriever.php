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
 * Past exchanges come most recent first, and upcoming exchanges soonest first (ADR 0074, 0111).
 */
interface TimelineRetriever
{
    /**
     * @throws UnknownContact
     */
    public function ofContact(ContactId $contact, Prospector $reader, \DateTimeImmutable $asOf, ?string $after, int $max): Timeline;

    /**
     * @throws UnknownOrganization
     */
    public function ofOrganization(OrganizationId $organization, Prospector $reader, \DateTimeImmutable $asOf, ?string $after, int $max): Timeline;

    /**
     * @throws UnknownContact
     */
    public function upcomingWithContact(ContactId $contact, Prospector $reader, \DateTimeImmutable $asOf, ?string $after, int $max): Timeline;

    /**
     * @throws UnknownOrganization
     */
    public function upcomingInOrganization(OrganizationId $organization, Prospector $reader, \DateTimeImmutable $asOf, ?string $after, int $max): Timeline;

    /**
     * @throws UnknownOrganization
     */
    public function toRedactIn(OrganizationId $organization, Prospector $reader, ?string $after, int $max): Timeline;
}
