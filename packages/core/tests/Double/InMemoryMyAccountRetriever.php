<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\Accounts\Application\Account\MyAccount;
use Prospecter\Core\Accounts\Application\Port\MyAccountRetriever;
use Prospecter\Core\Accounts\Domain\Exception\RemovedMember;
use Prospecter\Core\Accounts\Domain\Exception\UnknownAccount;
use Prospecter\Core\Accounts\Domain\Exception\UnknownMember;
use Prospecter\Core\Accounts\Domain\Model\AccountIntent;
use Prospecter\Core\Accounts\Domain\Model\ProfileId;
use Prospecter\Core\Accounts\Domain\Model\Role;
use Prospecter\Core\Accounts\Domain\Rule\AccountPossibilities;
use Prospecter\Core\SharedKernel\Application\Response\FileResponse;
use Prospecter\Core\SharedKernel\Domain\Company\LegalIdentity;
use Prospecter\Core\SharedKernel\Domain\Contact\Address;
use Prospecter\Core\SharedKernel\Domain\File\File;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Prospecter\Core\SharedKernel\Domain\Language\Language;
use Prospecter\Core\SharedKernel\Domain\Location\GeoPoint;

/**
 * Reads the members and the accounts that the in-memory repositories saved, as the adapter reads the table's items.
 */
final readonly class InMemoryMyAccountRetriever implements MyAccountRetriever
{
    public function __construct(private InMemoryDatabase $database)
    {
    }

    public function of(MemberId $me): MyAccount
    {
        $member = $this->database->member((string) $me) ?? throw UnknownMember::identifiedBy($me);
        if (null !== StateOf::the($member)->objectOrNull('removedAt', \DateTimeImmutable::class)) {
            throw RemovedMember::identifiedBy($me);
        }
        $account = $this->database->account((string) $member->accountId()) ?? throw UnknownAccount::identifiedBy($member->accountId());
        $memberState = StateOf::the($member);
        $state = StateOf::the($account);
        $identity = $state->object('legalIdentity', LegalIdentity::class);
        $address = $state->objectOrNull('address', Address::class);
        $geoPoint = $state->objectOrNull('geoPoint', GeoPoint::class);

        return new MyAccount(
            memberId: $member->id()->value,
            accountId: $account->id()->value,
            personId: $memberState->object('personId', ProfileId::class)->value,
            roles: array_map(static fn (Role $role): string => $role->value, $memberState->listOf('roles', Role::class)),
            organizationCorporateName: $identity->corporateName,
            organizationForm: $identity->form,
            organizationType: $identity->type,
            organizationLogo: FileResponse::orNone($state->objectOrNull('logo', File::class)),
            organizationStreet: $address?->street,
            organizationPostalCode: $address?->postalCode,
            organizationCity: $address?->city,
            organizationCountry: $address?->country,
            organizationLongitude: $geoPoint?->longitude,
            organizationLatitude: $geoPoint?->latitude,
            accountIntents: array_map(static fn (AccountIntent $intent): string => $intent->name, AccountPossibilities::given($account->id()->equals($member->accountId()), $member->administers(), null !== $state->objectOrNull('logo', File::class))),
            twoFactorRequired: $state->bool('twoFactorRequired'),
            language: $memberState->objectOrNull('language', Language::class)?->code(),
            createdAt: $state->object('createdAt', \DateTimeImmutable::class),
            modifiedAt: $state->object('modifiedAt', \DateTimeImmutable::class),
        );
    }
}
