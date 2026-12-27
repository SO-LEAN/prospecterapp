<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Contact\ViewOrganizationsOfContacts;

use Prospecter\Core\SharedKernel\Application\Response\FileResponse;

final readonly class OrganizationOfContact
{
    /**
     * @param \DateTimeImmutable|null $attachedAt none for an attachment recorded before Prospecting kept its date
     */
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
