<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\Prospecting\Application\Attachment\AttachmentFile;
use Prospecter\Core\Prospecting\Application\Attachment\ExchangeAttachments;
use Prospecter\Core\Prospecting\Application\Port\ExchangeAttachmentsRetriever;
use Prospecter\Core\Prospecting\Domain\Exception\UnknownExchange;
use Prospecter\Core\Prospecting\Domain\Model\Attachment;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeId;

/**
 * Reads the attachments of the exchanges that the in-memory repository saved, as the adapter reads them from the
 * exchange's item.
 */
final readonly class InMemoryExchangeAttachmentsRetriever implements ExchangeAttachmentsRetriever
{
    public function __construct(private InMemoryDatabase $database)
    {
    }

    public function of(ExchangeId $id): ExchangeAttachments
    {
        $exchange = $this->database->exchange($id->value) ?? throw UnknownExchange::identifiedBy($id);

        return new ExchangeAttachments(array_map(static fn (Attachment $attachment): AttachmentFile => new AttachmentFile($attachment->id->value, $attachment->name, $attachment->file), StateOf::the($exchange)->listOf('attachments', Attachment::class)));
    }
}
