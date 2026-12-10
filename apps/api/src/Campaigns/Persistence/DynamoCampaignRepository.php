<?php

declare(strict_types=1);

namespace App\Campaigns\Persistence;

use App\Shared\Persistence\Table;
use Prospecter\Core\Campaigns\Domain\Exception\UnknownCampaign;
use Prospecter\Core\Campaigns\Domain\Model\Campaign;
use Prospecter\Core\Campaigns\Domain\Model\CampaignId;
use Prospecter\Core\Campaigns\Domain\Repository\CampaignRepository;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Symfony\Component\DependencyInjection\Attribute\Target;

/** An account's campaigns, in its partition of Campaigns' table (ADR 0144). */
final readonly class DynamoCampaignRepository implements CampaignRepository
{
    public function __construct(#[Target] private Table $campaignsTable)
    {
    }

    public function get(AccountId $accountId, CampaignId $id): Campaign
    {
        return $this->find($accountId, $id) ?? throw UnknownCampaign::identifiedBy($id);
    }

    public function find(AccountId $accountId, CampaignId $id): ?Campaign
    {
        $document = $this->campaignsTable->item(CampaignsKeys::account($accountId->value), CampaignsKeys::campaign($id->value))['campaign'] ?? null;

        return null === $document ? null : CampaignDocument::campaign($document);
    }

    public function save(Campaign $campaign): void
    {
        $this->campaignsTable->transact([$this->campaignsTable->putting([
            'PK' => CampaignsKeys::account($campaign->accountId()->value),
            'SK' => CampaignsKeys::campaign($campaign->id()->value),
            'campaign' => CampaignDocument::of($campaign),
        ])]);
    }

    public function remove(Campaign $campaign): void
    {
        $this->campaignsTable->transact([$this->campaignsTable->deleting(CampaignsKeys::account($campaign->accountId()->value), CampaignsKeys::campaign($campaign->id()->value))]);
    }
}
