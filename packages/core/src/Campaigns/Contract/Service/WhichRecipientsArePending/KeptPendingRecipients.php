<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Contract\Service\WhichRecipientsArePending;

final class KeptPendingRecipients implements WhichRecipientsArePendingOutput
{
    public private(set) ?PendingRecipientsResponse $campaign = null;

    public function present(PendingRecipientsResponse $campaign): void
    {
        $this->campaign = $campaign;
    }
}
