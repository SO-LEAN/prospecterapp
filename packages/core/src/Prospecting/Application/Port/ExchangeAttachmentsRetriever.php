<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Port;

use Prospecter\Core\Prospecting\Application\Attachment\ExchangeAttachments;
use Prospecter\Core\Prospecting\Domain\Exception\UnknownExchange;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeId;

interface ExchangeAttachmentsRetriever
{
    /**
     * @throws UnknownExchange
     */
    public function of(ExchangeId $id): ExchangeAttachments;
}
