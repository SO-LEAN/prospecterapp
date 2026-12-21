<?php

declare(strict_types=1);

namespace App\Prospecting\Persistence;

use App\Shared\Persistence\Table;
use App\Shared\Typed;
use Prospecter\Core\Prospecting\Domain\Exception\UnknownContact;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Tells whether a person is a contact of an account, without restoring the organizations or the contact to attach
 * (ADR 0088). It reads the person's contact to attach by its key, then the links `CONTACT#<person>` that the account's
 * organizations write.
 */
final readonly class DynamoAccountContacts
{
    public function __construct(#[Target] private Table $prospectingTable)
    {
    }

    /**
     * @throws UnknownContact when the person is no contact of the account
     */
    public function ensureIsAContact(ContactId $contact, AccountId $account): void
    {
        if (null === $this->contactToAttachIn($contact, $account)) {
            $this->ensureIsNamedInTheAccount($contact, $account);
        }
    }

    /**
     * @return string|null the holder of the person's contact to attach in the account, none for a contact one of its
     *                     organizations names
     *
     * @throws UnknownContact when the person is no contact of the account
     */
    public function holderOfContactToAttach(ContactId $contact, AccountId $account): ?string
    {
        $toAttach = $this->contactToAttachIn($contact, $account);

        if (null === $toAttach) {
            $this->ensureIsNamedInTheAccount($contact, $account);

            return null;
        }

        return Typed::string($toAttach['holder']);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function contactToAttachIn(ContactId $contact, AccountId $account): ?array
    {
        $item = $this->prospectingTable->item(DynamoContactToAttachRepository::key($contact->value), DynamoContactToAttachRepository::CONTACT_TO_ATTACH);
        $toAttach = null === $item ? null : Typed::document($item['contactToAttach']);

        return null !== $toAttach && $account->value === $toAttach['accountId'] ? $toAttach : null;
    }

    /**
     * @throws UnknownContact
     */
    private function ensureIsNamedInTheAccount(ContactId $contact, AccountId $account): void
    {
        if (!array_any($this->prospectingTable->query(OrganizationKeys::contact($contact->value)), static fn (array $link): bool => $account->value === $link['accountId'])) {
            throw UnknownContact::identifiedBy($contact);
        }
    }
}
