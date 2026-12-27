<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Domain\Repository;

use Prospecter\Core\Connectors\Domain\Model\CalendarEntry;
use Prospecter\Core\Connectors\Domain\Model\ContactId;
use Prospecter\Core\Connectors\Domain\Model\ExchangeId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

interface CalendarEntryRepository
{
    public function find(ExchangeId $exchange): ?CalendarEntry;

    /**
     * @return list<CalendarEntry>
     */
    public function ofContact(ContactId $contact): array;

    /**
     * @return list<CalendarEntry>
     */
    public function ofMember(MemberId $member): array;

    public function save(CalendarEntry $entry): void;

    public function remove(CalendarEntry $entry): void;
}
