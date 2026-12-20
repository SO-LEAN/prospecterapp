<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Recipient\WhichRecipientsArePending;

use Prospecter\Core\Campaigns\Application\Port\CampaignSheetRetriever;
use Prospecter\Core\Campaigns\Contract\Service\WhichRecipientsArePending\WhichRecipientsArePending;
use Prospecter\Core\Campaigns\Contract\Service\WhichRecipientsArePending\WhichRecipientsArePendingOutput;
use Prospecter\Core\Campaigns\Contract\Service\WhichRecipientsArePending\WhichRecipientsArePendingService;
use Prospecter\Core\Campaigns\Domain\Model\CampaignId;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

final readonly class WhichRecipientsArePendingHandler implements QueryHandler, WhichRecipientsArePendingService
{
    public function __construct(private CampaignSheetRetriever $campaignSheetRetriever)
    {
    }

    public function __invoke(WhichRecipientsArePending $query, WhichRecipientsArePendingOutput $output): void
    {
        $campaign = $this->campaignSheetRetriever->find(new AccountId($query->accountId), new CampaignId($query->campaignId));

        if (null !== $campaign) {
            $output->present($campaign->recipientsAmong($query->personIds));
        }
    }
}
