<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Account;

use Prospecter\Core\SharedKernel\Application\Response\FileResponse;

final readonly class MyAccount
{
    /**
     * @param list<string> $roles          my roles' values: ROLE_USER, ROLE_PROSPECTOR...
     * @param list<string> $accountIntents the names of what I may change in my organization: ReviseLegalIdentity, ChangeLogo, Relocate
     * @param string|null  $language       the code of the language I chose, fr or en, or null until I choose one
     */
    public function __construct(
        public string $memberId,
        public string $accountId,
        public string $personId,
        public array $roles,
        public ?string $organizationCorporateName,
        public ?string $organizationForm,
        public ?string $organizationType,
        public ?FileResponse $organizationLogo,
        public ?string $organizationStreet,
        public ?string $organizationPostalCode,
        public ?string $organizationCity,
        public ?string $organizationCountry,
        public ?float $organizationLongitude,
        public ?float $organizationLatitude,
        public array $accountIntents,
        public bool $twoFactorRequired,
        public ?string $language,
        public \DateTimeImmutable $createdAt,
        public \DateTimeImmutable $modifiedAt,
    ) {
    }
}
