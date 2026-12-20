<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Campaign\ViewCampaign;

use Prospecter\Core\Campaigns\Application\Port\CampaignSheetRetriever;
use Prospecter\Core\Campaigns\Domain\Model\CampaignId;
use Prospecter\Core\Campaigns\Domain\Port\Campaigners;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * The campaign in the member's account. The client counts its recipients processed today with the query's time and
 * clock.
 */
final readonly class ViewCampaignHandler implements QueryHandler
{
    public function __construct(
        private CampaignSheetRetriever $campaignSheetRetriever,
        private Campaigners $campaigners,
    ) {
    }

    public function __invoke(ViewCampaign $query, ViewCampaignOutput $output): void
    {
        $output->present($this->campaignSheetRetriever->detail($this->campaigners->accountOf(new MemberId($query->memberId)), new CampaignId($query->campaignId)));
    }
}
