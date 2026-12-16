<?php

declare(strict_types=1);

namespace App\Campaigns\Persistence;

use App\Shared\Persistence\Table;
use Prospecter\Core\Campaigns\Domain\Model\Holder;
use Prospecter\Core\Campaigns\Domain\Model\ProspectingStatus;
use Prospecter\Core\Campaigns\Domain\Repository\ProspectingStatusRepository;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * The prospecting status of a holder, as Prospecting last reported it (ADR 0138): `ACCOUNT#<account>` /
 * `STATUS#<kind>#<id>`, with its `status`. A holder never contacted has no item.
 */
final readonly class DynamoProspectingStatusRepository implements ProspectingStatusRepository
{
    public function __construct(#[Target] private Table $campaignsTable)
    {
    }

    public function keep(AccountId $accountId, Holder $holder, ProspectingStatus $status): void
    {
        $this->campaignsTable->transact([$this->campaignsTable->putting([
            'PK' => CampaignsKeys::account($accountId->value),
            'SK' => CampaignsKeys::status($holder->kind->value, $holder->id->value),
            'status' => $status->value,
        ])]);
    }

    public function forget(AccountId $accountId, Holder $holder): void
    {
        $this->campaignsTable->transact([$this->campaignsTable->deleting(CampaignsKeys::account($accountId->value), CampaignsKeys::status($holder->kind->value, $holder->id->value))]);
    }
}
