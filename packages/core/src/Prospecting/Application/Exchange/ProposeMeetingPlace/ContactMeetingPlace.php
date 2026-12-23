<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Exchange\ProposeMeetingPlace;

use Prospecter\Core\Prospecting\Domain\Exception\ContactToAttachOfAnother;

/**
 * The address of a contact's organization, proposed as the place to meet them, or none. The client writes it on one
 * line and names the country in its own language. Until a contact is attached, only their holder may ask for it, and
 * they get none (ADR 0146).
 */
final readonly class ContactMeetingPlace
{
    public function __construct(
        public ?string $street = null,
        public ?string $postalCode = null,
        public ?string $city = null,
        public ?string $country = null,
        public ?string $contactToAttachHolderId = null,
    ) {
    }

    /**
     * @throws ContactToAttachOfAnother
     */
    #[\NoDiscard]
    public function placeFor(string $readerId): self
    {
        if (null !== $this->contactToAttachHolderId && $readerId !== $this->contactToAttachHolderId) {
            throw ContactToAttachOfAnother::untilAttached();
        }

        return $this;
    }
}
