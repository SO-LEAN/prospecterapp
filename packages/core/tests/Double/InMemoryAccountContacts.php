<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\Prospecting\Domain\Exception\UnknownContact;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\ContactToAttach;
use Prospecter\Core\Prospecting\Domain\Model\Organization;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * Tells whether a person is a contact of an account, from what the in-memory repositories saved, as the adapter reads
 * it: the person's contact to attach in the account, or an organization of the account that names them.
 */
final class InMemoryAccountContacts
{
    /**
     * @throws UnknownContact when the person is no contact of the account
     */
    public static function ensureIsAContact(InMemoryDatabase $database, ContactId $contact, AccountId $account): void
    {
        if (null === self::contactToAttachIn($database, $contact, $account)) {
            self::ensureIsNamedInTheAccount($database, $contact, $account);
        }
    }

    /**
     * @return string|null the holder of the person's contact to attach in the account, none for a contact one of its
     *                     organizations names
     *
     * @throws UnknownContact when the person is no contact of the account
     */
    public static function holderOfContactToAttach(InMemoryDatabase $database, ContactId $contact, AccountId $account): ?string
    {
        $toAttach = self::contactToAttachIn($database, $contact, $account);

        if (null === $toAttach) {
            self::ensureIsNamedInTheAccount($database, $contact, $account);

            return null;
        }

        return StateOf::the($toAttach)->object('holder', MemberId::class)->value;
    }

    private static function contactToAttachIn(InMemoryDatabase $database, ContactId $contact, AccountId $account): ?ContactToAttach
    {
        $toAttach = $database->contactToAttach($contact->value);

        return null !== $toAttach && StateOf::the($toAttach)->object('accountId', AccountId::class)->equals($account) ? $toAttach : null;
    }

    /**
     * @throws UnknownContact
     */
    private static function ensureIsNamedInTheAccount(InMemoryDatabase $database, ContactId $contact, AccountId $account): void
    {
        $named = array_any($database->organizations(), static fn (Organization $organization): bool => StateOf::the($organization)->object('accountId', AccountId::class)->equals($account)
            && array_any(StateOf::the($organization)->listOf('contacts', ContactId::class), $contact->equals(...)));

        if (!$named) {
            throw UnknownContact::identifiedBy($contact);
        }
    }
}
