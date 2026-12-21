<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Port;

use Prospecter\Core\Prospecting\Application\Exchange\ProposeMeetingPlace\ContactMeetingPlace;
use Prospecter\Core\Prospecting\Domain\Exception\UnknownContact;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * Reads where to meet a contact without restoring their organizations (ADR 0088): the address of the first of the
 * account's organizations that names them and has one (`Address::pointsToAPlace()`).
 */
interface MeetingPlaceRetriever
{
    /**
     * @throws UnknownContact when the person is no contact of the account
     */
    public function proposedFor(ContactId $contact, AccountId $account): ContactMeetingPlace;
}
