<?php

declare(strict_types=1);

namespace App\Sales\Persistence;

use App\Shared\Persistence\Documents;
use App\Shared\Typed;
use Prospecter\Core\Sales\Domain\Model\ExchangeFact;
use Prospecter\Core\Sales\Domain\Model\ExchangeId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

final class ExchangeFactDocument
{
    /**
     * @return array{PK: string, SK: string, revision: int, present: bool, status: ?string, notedAt: ?string}
     */
    public static function item(ExchangeFact $fact): array
    {
        return [
            'PK' => SalesKeys::exchangesOf($fact->accountId->value),
            'SK' => SalesKeys::exchange($fact->id->value),
            'revision' => $fact->revision,
            'present' => $fact->present,
            'status' => $fact->status,
            'notedAt' => Documents::momentOrNone($fact->notedAt),
        ];
    }

    /**
     * @param array<string, mixed> $item
     */
    public static function fact(AccountId $accountId, array $item): ExchangeFact
    {
        return new ExchangeFact(
            $accountId,
            new ExchangeId(SalesKeys::exchangeOf(Typed::string($item['SK']))),
            Typed::int($item['revision']),
            Typed::bool($item['present']),
            Typed::stringOrNull($item['status'] ?? null),
            Documents::momentOfOrNone(Typed::stringOrNull($item['notedAt'] ?? null)),
        );
    }
}
