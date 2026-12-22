<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Contract\Service\WhichRecipientsArePending;

interface WhichRecipientsArePendingService
{
    public function __invoke(WhichRecipientsArePending $query, WhichRecipientsArePendingOutput $output): void;
}
