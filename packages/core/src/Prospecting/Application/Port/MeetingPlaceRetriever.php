<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Port;

use Prospecter\Core\Prospecting\Application\Exchange\ProposeMeetingPlace\ContactMeetingPlace;
use Prospecter\Core\Prospecting\Domain\Exception\UnknownContact;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

interface MeetingPlaceRetriever
{
    /**
     * @throws UnknownContact when the person is no contact of the account
     */
    public function proposedFor(ContactId $contact, AccountId $account): ContactMeetingPlace;
}
