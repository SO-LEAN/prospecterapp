<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\Prospecting\Application\Contact\ViewOrganizationsOfContacts\OrganizationOfContact;
use Prospecter\Core\Prospecting\Application\Port\OrganizationOfContactRetriever;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\Organization;
use Prospecter\Core\SharedKernel\Application\Response\FileResponse;
use Prospecter\Core\SharedKernel\Domain\Company\LegalIdentity;
use Prospecter\Core\SharedKernel\Domain\Contact\Address;
use Prospecter\Core\SharedKernel\Domain\File\File;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * The DynamoDB retriever in the scenarios. It reads the account's organizations that name each contact, without
 * their getters. It sorts them by their ids, as the table's links give them.
 */
final readonly class InMemoryOrganizationOfContactRetriever implements OrganizationOfContactRetriever
{
    public function __construct(private InMemoryDatabase $database)
    {
    }

    public function ofContacts(array $contacts, AccountId $accountId): array
    {
        $organizations = array_filter($this->database->organizations(), static fn (Organization $organization): bool => $organization->isProspectedBy($accountId));
        usort($organizations, static fn (Organization $one, Organization $other): int => strcmp($one->id()->value, $other->id()->value));
        $ofContacts = [];

        foreach ($contacts as $contact) {
            $naming = array_filter($organizations, static fn (Organization $organization): bool => self::names($organization, $contact));
            $ofContacts[$contact->value] = array_values(array_map(static fn (Organization $organization): OrganizationOfContact => self::organizationOfContact($organization, $contact), $naming));
        }

        return $ofContacts;
    }

    public function ofNamedContacts(array $contacts, AccountId $accountId): array
    {
        return array_filter($this->ofContacts($contacts, $accountId));
    }

    private static function names(Organization $organization, ContactId $contact): bool
    {
        return array_any(StateOf::the($organization)->listOf('contacts', ContactId::class), $contact->equals(...));
    }

    private static function organizationOfContact(Organization $organization, ContactId $contact): OrganizationOfContact
    {
        $state = StateOf::the($organization);
        $address = $state->objectOrNull('address', Address::class);

        return new OrganizationOfContact($organization->id()->value, $state->object('legalIdentity', LegalIdentity::class)->fullName(), $state->mapOf('attachedAt', \DateTimeImmutable::class)[$contact->value] ?? null, FileResponse::orNone($state->objectOrNull('logo', File::class)), $address?->postalCode, $address?->city, $address?->country);
    }
}
