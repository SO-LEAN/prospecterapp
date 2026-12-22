<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Port;

use Prospecter\Core\Prospecting\Application\Attachment\ExchangeAttachments;
use Prospecter\Core\Prospecting\Domain\Exception\UnknownExchange;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeId;

/**
 * Reads the files attached to an exchange, without restoring it (ADR 0088).
 */
interface ExchangeAttachmentsRetriever
{
    /**
     * @throws UnknownExchange
     */
    public function of(ExchangeId $id): ExchangeAttachments;
}
