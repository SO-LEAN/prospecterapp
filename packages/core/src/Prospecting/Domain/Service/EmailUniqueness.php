<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Service;

use Prospecter\Core\Prospecting\Domain\Model\Organization;
use Prospecter\Core\Prospecting\Domain\Repository\OrganizationRepository;
use Prospecter\Core\SharedKernel\Domain\Contact\EmailAlreadyUsed;

/** The rule covers the account's whole prospecting base, which no single organization reaches (ADR 0039). */
final readonly class EmailUniqueness
{
    public function __construct(private OrganizationRepository $organizations)
    {
    }

    /**
     * @throws EmailAlreadyUsed
     */
    public function ensureAvailableFor(Organization $organization): void
    {
        $email = $organization->contactDetails()->email;

        if (null !== $email && $this->organizations->isEmailUsed($organization->accountId(), $email, except: $organization->id())) {
            throw EmailAlreadyUsed::byAnother();
        }
    }
}
