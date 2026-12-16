<?php

declare(strict_types=1);

namespace App\Campaigns\Persistence;

use App\Shared\Persistence\Table;
use App\Shared\Typed;
use Prospecter\Core\Campaigns\Domain\Model\HolderKind;

/**
 * The statuses that `DynamoProspectingStatusRepository` keeps for one kind of holder, read in one `Query` of their
 * range (ADR 0138).
 */
final class StatusItems
{
    /**
     * @return array<string, string> each holder's status, by holder id
     */
    public static function of(Table $campaignsTable, string $account, HolderKind $kind): array
    {
        $statuses = [];

        foreach ($campaignsTable->queryBetween($account, null, ...CampaignsKeys::statuses($kind->value)) as $item) {
            $statuses[CampaignsKeys::holderOfStatus($kind->value, Typed::string($item['SK']))] = Typed::string($item['status']);
        }

        return $statuses;
    }
}
