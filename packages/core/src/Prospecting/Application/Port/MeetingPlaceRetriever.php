<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Port;

use Prospecter\Core\Prospecting\Application\Exchange\ProposeMeetingPlace\MeetingPlace;
use Prospecter\Core\Prospecting\Domain\Exception\ContactToAttachOfAnother;
use Prospecter\Core\Prospecting\Domain\Exception\UnknownContact;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\Prospector;

/**
 * Reads where to meet a contact without restoring their organizations (ADR 0088): the address of the first of the
 * reader's account's organizations that names them and has one (`Address::pointsToAPlace()`).
 */
interface MeetingPlaceRetriever
{
    /**
     * @return MeetingPlace|null none when none of the contact's organizations has an address, and for a contact the
     *                           reader holds until they attach them
     *
     * @throws UnknownContact           when the person is no contact of the reader's account
     * @throws ContactToAttachOfAnother when the person is a contact to attach another member holds
     */
    public function proposedFor(ContactId $contact, Prospector $reader): ?MeetingPlace;
}
