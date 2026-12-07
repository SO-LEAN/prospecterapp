<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Contact\ConsultOrganizationsOfContacts;

use Prospecter\Core\SharedKernel\Application\Response\FileResponse;

/**
 * An organization a contact is part of, as the contact list names it and shows it, and when the contact was attached
 * to it. An attachment recorded before Prospecting kept the moment has none. Its postal code, city and country locate it,
 * so that a client can work out its school holiday zone.
 */
final readonly class OrganizationOfContact
{
    public function __construct(
        public string $id,
        public string $fullName,
        public ?\DateTimeImmutable $attachedAt,
        public ?FileResponse $logo,
        public ?string $postalCode,
        public ?string $city,
        public ?string $country,
    ) {
    }
}
