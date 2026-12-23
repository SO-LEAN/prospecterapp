<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Domain\Model;

final readonly class CalendarEvent
{
    public function __construct(
        public ExchangeId $exchange,
        public Channel $channel,
        public \DateTimeImmutable $startsAt,
        public \DateTimeImmutable $endsAt,
        public ?string $venue,
        public ?ContactId $contact,
        public ?string $contactName,
        public ?OrganizationId $organization,
        public ?string $organizationName,
        public ?int $reminderMinutesBefore,
        public bool $createsALink = false,
        public ?Guest $guest = null,
    ) {
    }
}
