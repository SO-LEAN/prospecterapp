<?php

declare(strict_types=1);

namespace App\Prospecting\Persistence;

use App\Shared\Persistence\Table;
use App\Shared\Typed;
use Prospecter\Core\Prospecting\Application\Attachment\AttachmentFile;
use Prospecter\Core\Prospecting\Application\Attachment\ExchangeAttachments;
use Prospecter\Core\Prospecting\Application\Port\ExchangeAttachmentsRetriever;
use Prospecter\Core\Prospecting\Domain\Exception\UnknownExchange;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeId;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Reads the files attached to an exchange from the item that `DynamoExchangeRepository` writes. It does not restore
 * the exchange (ADR 0088).
 */
final readonly class DynamoExchangeAttachmentsRetriever implements ExchangeAttachmentsRetriever
{
    public function __construct(#[Target] private Table $prospectingTable)
    {
    }

    public function of(ExchangeId $id): ExchangeAttachments
    {
        $item = $this->prospectingTable->item(ExchangeKeys::exchange($id->value), ExchangeKeys::EXCHANGE) ?? throw UnknownExchange::identifiedBy($id);

        return new ExchangeAttachments(array_map(self::fileOf(...), Typed::documents(Typed::document($item['exchange'])['attachments'] ?? [])));
    }

    /**
     * @param array<string, mixed> $document
     */
    private static function fileOf(array $document): AttachmentFile
    {
        return new AttachmentFile(Typed::string($document['id']), Typed::string($document['name']), Typed::string($document['file']));
    }
}
