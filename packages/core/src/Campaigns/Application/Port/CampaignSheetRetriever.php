<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Port;

use Prospecter\Core\Campaigns\Application\Campaign\CampaignDetail;
use Prospecter\Core\Campaigns\Application\Campaign\CampaignList;
use Prospecter\Core\Campaigns\Application\CampaignSheet;
use Prospecter\Core\Campaigns\Domain\Exception\UnknownCampaign;
use Prospecter\Core\Campaigns\Domain\Model\CampaignId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

interface CampaignSheetRetriever
{
    /** @throws UnknownCampaign */
    public function get(AccountId $accountId, CampaignId $id): CampaignSheet;

    /** @throws UnknownCampaign */
    public function detail(AccountId $accountId, CampaignId $id): CampaignDetail;

    public function find(AccountId $accountId, CampaignId $id): ?CampaignSheet;

    /**
     * @param list<CampaignId> $ids
     *
     * @return array<string, string> by campaign id
     */
    public function namesOf(AccountId $accountId, array $ids): array;

    /**
     * @return list<CampaignSheet> newest first (ADR 0144)
     */
    public function ofAccount(AccountId $accountId): array;

    /** Newest first (ADR 0144). */
    public function listOf(AccountId $accountId): CampaignList;
}
