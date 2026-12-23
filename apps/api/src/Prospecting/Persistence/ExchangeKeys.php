<?php

declare(strict_types=1);

namespace App\Prospecting\Persistence;

use App\Shared\Persistence\Documents;
use App\Shared\Typed;

final class ExchangeKeys
{
    public const string EXCHANGE = 'EXCHANGE';

    public const string FINGERPRINT = 'FINGERPRINT';

    /**
     * The key stays once the exchange is erased (ADR 0166).
     */
    public static function fingerprint(string $accountId, string $fingerprint): string
    {
        return sprintf('%s#%s#%s', self::FINGERPRINT, $accountId, $fingerprint);
    }

    public static function fingerprintsOf(string $accountId, string $contact): string
    {
        return sprintf('FINGERPRINTS#%s#%s', $accountId, $contact);
    }

    public static function exchange(string $id): string
    {
        return self::EXCHANGE.'#'.$id;
    }

    public static function keptFor(string $organization): string
    {
        return 'EXCHANGES#'.$organization;
    }

    public static function timeline(string $accountId, string $contact): string
    {
        return sprintf('TIMELINE#%s#%s', $accountId, $contact);
    }

    public static function organizationTimeline(string $organization): string
    {
        return 'ORGANIZATION_TIMELINE#'.$organization;
    }

    public static function ofAccount(string $accountId): string
    {
        return 'ACCOUNT_EXCHANGES#'.$accountId;
    }

    public static function toRedact(string $organization): string
    {
        return 'TO_REDACT#'.$organization;
    }

    public static function agenda(string $member): string
    {
        return 'AGENDA#'.$member;
    }

    public static function calendar(string $member): string
    {
        return 'CALENDAR#'.$member;
    }

    /**
     * @param array<string, mixed> $document
     */
    public static function calendarPositionOf(array $document): string
    {
        return Typed::string(Typed::document($document['facts'])['occurredAt']).'#'.Typed::string($document['id']);
    }

    public static function positionAfter(\DateTimeImmutable $moment): string
    {
        return Documents::moment($moment).'#~';
    }

    public static function positionBefore(\DateTimeImmutable $moment): string
    {
        return Documents::moment($moment).'#';
    }

    /**
     * It is also a slice's cursor.
     *
     * @param array<string, mixed> $document
     */
    public static function positionOf(array $document): string
    {
        return Documents::moment(ExchangeDocument::listedAt($document)).'#'.Typed::string($document['id']);
    }
}
