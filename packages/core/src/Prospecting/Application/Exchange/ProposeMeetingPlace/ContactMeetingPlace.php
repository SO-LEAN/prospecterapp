<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Exchange\ProposeMeetingPlace;

use Prospecter\Core\Prospecting\Domain\Exception\ContactToAttachOfAnother;

final readonly class ContactMeetingPlace
{
    public function __construct(public ?MeetingPlace $place, public ?string $contactToAttachHolderId = null)
    {
    }

    /**
     * @throws ContactToAttachOfAnother
     */
    #[\NoDiscard]
    public function placeFor(string $readerId): ?MeetingPlace
    {
        if (null !== $this->contactToAttachHolderId && $readerId !== $this->contactToAttachHolderId) {
            throw ContactToAttachOfAnother::untilAttached();
        }

        return $this->place;
    }
}
