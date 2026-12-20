<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Port;

use Prospecter\Core\Campaigns\Application\Campaign\CampaignDetail;
use Prospecter\Core\Campaigns\Application\Campaign\CampaignList;
use Prospecter\Core\Campaigns\Application\CampaignSheet;
use Prospecter\Core\Campaigns\Domain\Exception\UnknownCampaign;
use Prospecter\Core\Campaigns\Domain\Model\CampaignId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * Reads an account's campaigns as their repository saved them, without restoring them (ADR 0088). It asks the domain
 * for their targeted tags and for the intents their state allows. With a campaign that follows the tags, it reads the
 * tag sources of every contact the account keeps, to count its target.
 */
interface CampaignSheetRetriever
{
    /**
     * @throws UnknownCampaign when the account has no campaign with this id
     */
    public function get(AccountId $accountId, CampaignId $id): CampaignSheet;

    /**
     * @throws UnknownCampaign when the account has no campaign with this id
     */
    public function detail(AccountId $accountId, CampaignId $id): CampaignDetail;

    /** Null when the account has no campaign with this id. */
    public function find(AccountId $accountId, CampaignId $id): ?CampaignSheet;

    /**
     * @param list<CampaignId> $ids
     *
     * @return array<string, string> the name of each of these campaigns that the account has, by id
     */
    public function namesOf(AccountId $accountId, array $ids): array;

    /**
     * @return list<CampaignSheet> every campaign of the account, newest first (ADR 0144)
     */
    public function ofAccount(AccountId $accountId): array;

    /** Every campaign of the account, newest first, as the team lists them (ADR 0144). */
    public function listOf(AccountId $accountId): CampaignList;
}
