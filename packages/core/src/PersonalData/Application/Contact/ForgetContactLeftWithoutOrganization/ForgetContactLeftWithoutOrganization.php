<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Application\Contact\ForgetContactLeftWithoutOrganization;

final readonly class ForgetContactLeftWithoutOrganization
{
    /**
     * @param string $readerId the member whose gesture left the contact alone
     */
    public function __construct(
        public string $readerId,
        public string $contactId,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
