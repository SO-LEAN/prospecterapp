<?php

declare(strict_types=1);

namespace App\Prospecting\Persistence;

use App\Shared\Persistence\Documents;
use App\Shared\Persistence\Table;
use Prospecter\Core\Prospecting\Application\Contact\ArrangeContacts\ContactRange;
use Prospecter\Core\Prospecting\Application\Contact\ArrangeContacts\ListedContact;
use Prospecter\Core\Prospecting\Domain\Model\Temperature;

/**
 * The keys that list the contacts an account knows, on their follow-up's item, in the three orders of the contacts'
 * list: GSI1 the most recently known first, GSI2 from the coldest, GSI3 from the warmest. Both temperature orders put
 * a contact in a group (without a conversation, by their last conversation, or interlocutor of an open opportunity),
 * then the most recently known first and the newest first. GSI2 reads ascending, so it keeps the moment a contact was
 * known and its id inverted.
 */
final class ContactStandingKeys
{
    private const string WITHOUT_CONVERSATION = '0';
    private const string BY_CONVERSATION = '1';
    private const string HOT = '2';
    private const string BEFORE_EVERY_KEY = ' ';
    private const string AFTER_EVERY_KEY = '~';
    private const string AFTER_THE_GROUP = '$';
    private const string HEXADECIMAL_DIGITS = '0123456789abcdef';

    public static function ofAccount(string $accountId): string
    {
        return 'CONTACT_STANDINGS#'.$accountId;
    }

    /**
     * @return array<string, string>
     */
    public static function of(string $accountId, ListedContact $contact): array
    {
        $partition = self::ofAccount($accountId);

        return [
            'GSI1PK' => $partition,
            'GSI1SK' => self::sortKeyIn(Table::BY_GSI1, $contact),
            'GSI2PK' => $partition,
            'GSI2SK' => self::sortKeyIn(Table::BY_GSI2, $contact),
            'GSI3PK' => $partition,
            'GSI3SK' => self::sortKeyIn(Table::BY_GSI3, $contact),
        ];
    }

    public static function indexOf(ContactRange $range): string
    {
        return match ($range->order()) {
            ContactRange::COLDEST => Table::BY_GSI2,
            ContactRange::WARMEST => Table::BY_GSI3,
            default => Table::BY_GSI1,
        };
    }

    public static function readsDescending(ContactRange $range): bool
    {
        return Table::BY_GSI2 !== self::indexOf($range);
    }

    public static function sortKeyIn(string $index, ListedContact $contact): string
    {
        $knownSince = Documents::moment($contact->knownSince);

        return match ($index) {
            Table::BY_GSI2 => self::groupOf($contact).self::inverted($knownSince).'#'.self::inverted($contact->personId),
            Table::BY_GSI3 => self::groupOf($contact).$knownSince.'#'.$contact->personId,
            default => $knownSince.'#'.$contact->personId,
        };
    }

    /**
     * @return array{string, string} the lowest and the highest sort key of the range, both included
     */
    public static function boundsOf(ContactRange $range): array
    {
        $period = $range->period();

        return match ($range->temperature()) {
            null => [self::BEFORE_EVERY_KEY, self::AFTER_EVERY_KEY],
            Temperature::Hot => [self::HOT.'#', self::HOT.self::AFTER_THE_GROUP],
            Temperature::None => [self::WITHOUT_CONVERSATION.'#', self::WITHOUT_CONVERSATION.self::AFTER_THE_GROUP],
            default => [
                self::BY_CONVERSATION.'#'.(null === $period?->since ? '' : Documents::moment($period->since)),
                null === $period?->before ? self::BY_CONVERSATION.self::AFTER_THE_GROUP : self::BY_CONVERSATION.'#'.Documents::moment($period->before),
            ],
        };
    }

    private static function groupOf(ListedContact $contact): string
    {
        return match (true) {
            $contact->interlocutorOfAnOpenOpportunity => self::HOT.'#',
            null === $contact->lastConversation => self::WITHOUT_CONVERSATION.'#',
            default => self::BY_CONVERSATION.'#'.Documents::moment($contact->lastConversation).'#',
        };
    }

    /**
     * The same key, sorted the other way: each digit and each hexadecimal letter takes its complement.
     */
    private static function inverted(string $sortKey): string
    {
        return strtr($sortKey, self::HEXADECIMAL_DIGITS, strrev(self::HEXADECIMAL_DIGITS));
    }
}
