<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Recipient\ListCampaignRecipients;

use Prospecter\Core\Campaigns\Application\Port\CampaignSheetRetriever;
use Prospecter\Core\Campaigns\Domain\Model\CampaignId;
use Prospecter\Core\Campaigns\Domain\Port\Campaigners;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

final readonly class ListCampaignRecipientsHandler implements QueryHandler
{
    public function __construct(
        private CampaignSheetRetriever $campaignSheetRetriever,
        private Campaigners $campaigners,
    ) {
    }

    public function __invoke(ListCampaignRecipients $query, ListCampaignRecipientsOutput $output): void
    {
        $accountId = $this->campaigners->accountOf(new MemberId($query->memberId));
        $output->present($this->campaignSheetRetriever->get($accountId, new CampaignId($query->campaignId)));
    }
}
