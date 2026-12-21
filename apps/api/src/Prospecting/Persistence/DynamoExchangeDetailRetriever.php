<?php

declare(strict_types=1);

namespace App\Prospecting\Persistence;

use App\Shared\Persistence\Documents;
use App\Shared\Persistence\Table;
use App\Shared\Typed;
use Prospecter\Core\Prospecting\Application\Exchange\ViewExchange\AttachmentDetail;
use Prospecter\Core\Prospecting\Application\Exchange\ViewExchange\ExchangeDetail;
use Prospecter\Core\Prospecting\Application\OrganizationSheet;
use Prospecter\Core\Prospecting\Application\Port\ExchangeDetailRetriever;
use Prospecter\Core\Prospecting\Domain\Exception\UnknownExchange;
use Prospecter\Core\Prospecting\Domain\Exception\UnknownOrganization;
use Prospecter\Core\Prospecting\Domain\Model\Attachment;
use Prospecter\Core\Prospecting\Domain\Model\ContactPresence;
use Prospecter\Core\Prospecting\Domain\Model\Exchange;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeId;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Model\Prospector;
use Prospecter\Core\Prospecting\Domain\Rule\ExchangeConformity;
use Prospecter\Core\Prospecting\Domain\Rule\ExchangeReading;
use Prospecter\Core\SharedKernel\Domain\Gesture\Origin;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Reads an exchange's detail from the item `EXCHANGE#<id>` / `EXCHANGE` that `DynamoExchangeRepository` writes,
 * without restoring the exchange (ADR 0088). It reads the exchange as its reader may read it, and adds what is to
 * redact. The core's rules decide both. For an exchange without a contact, it also reads the sheet of the organization
 * itself.
 */
final readonly class DynamoExchangeDetailRetriever implements ExchangeDetailRetriever
{
    public function __construct(#[Target] private Table $prospectingTable, private DynamoOrganizationSheetRetriever $organizationSheets)
    {
    }

    public function get(ExchangeId $id, Prospector $reader): ExchangeDetail
    {
        $item = $this->prospectingTable->item(ExchangeKeys::exchange($id->value), ExchangeKeys::EXCHANGE) ?? throw UnknownExchange::identifiedBy($id);
        $document = Typed::document($item['exchange']);

        return self::detailOf($document, $reader, $this->organizationItselfOf($document));
    }

    /**
     * An exchange with no contact is held with the organization itself. Stopping prospecting erases the organization
     * at once and its exchanges later: until then, the exchange is read without it.
     *
     * @param array<string, mixed> $document
     */
    private function organizationItselfOf(array $document): ?OrganizationSheet
    {
        if (null !== $document['contact']) {
            return null;
        }

        try {
            return $this->organizationSheets->get(new OrganizationId(Typed::strings($document['keptFor'])[0]));
        } catch (UnknownOrganization) {
            return null;
        }
    }

    /**
     * @param array<string, mixed> $document
     */
    private static function detailOf(array $document, Prospector $reader, ?OrganizationSheet $organizationItself): ExchangeDetail
    {
        $facts = Typed::document($document['facts']);
        $status = ExchangeDocument::statusOf($document);
        $text = Typed::stringOrNull($facts['text']);
        $contact = Typed::stringOrNull($document['contact']);
        $correction = ExchangeDocument::correctionOf($document['lastCorrection'] ?? null);
        $redacted = ExchangeDocument::correctionOf($document['redacted'] ?? null);
        $contactForgotten = Typed::bool($document['contactForgotten'] ?? false);
        $attachments = ExchangeDocument::attachmentsOf($document);
        $read = ExchangeReading::readsTheAttachments($reader) ? $attachments : [];
        $attachmentsToRedact = ExchangeConformity::areAttachmentsToRedact($contactForgotten);
        $importedFrom = null === ($document['importedFrom'] ?? null) ? null : Typed::document($document['importedFrom']);

        return new ExchangeDetail(
            id: Typed::string($document['id']),
            accountId: Typed::string($document['accountId']),
            personId: $contact,
            contactPresence: ContactPresence::ofTheContact(null !== $contact, $contactForgotten)?->value,
            channel: Typed::string($facts['channel']),
            direction: Typed::string($facts['direction']),
            occurredAt: Documents::momentOf(Typed::string($facts['occurredAt'])),
            status: $status->value,
            canceller: ExchangeDocument::cancellerOf($document),
            durationInMinutes: ExchangeDocument::durationInMinutesOf($facts),
            text: $text,
            place: Typed::stringOrNull($facts['place'] ?? null),
            link: Typed::stringOrNull($facts['link'] ?? null),
            linkAwaited: Exchange::awaitsALink(ExchangeDocument::linkRequestedOf($document), $status),
            textFlagged: ExchangeReading::isTextFlagged(null !== $text, $reader),
            textToRedact: ExchangeConformity::isTextToRedact(null !== $text, $contactForgotten, null !== $redacted),
            toRedact: ExchangeConformity::isToRedact($contactForgotten, null !== $redacted, [] !== $attachments),
            organizationIds: Typed::strings($document['keptFor']),
            createdBy: Typed::string($document['createdBy']),
            createdAt: Documents::momentOf(Typed::string($document['createdAt'])),
            correctedBy: $correction?->by->value,
            correctedAt: $correction?->at,
            redactedBy: $redacted?->by->value,
            redactedAt: $redacted?->at,
            attachments: array_map(static fn (Attachment $attachment): AttachmentDetail => new AttachmentDetail($attachment->id->value, $attachment->name, $attachment->size, $attachment->mediaType, $attachmentsToRedact), $read),
            hiddenAttachments: count($attachments) - count($read),
            campaignId: Typed::stringOrNull($document['campaignId'] ?? null),
            bookedByLink: Typed::bool($document['bookedByLink'] ?? false),
            importedFrom: null === $importedFrom ? null : Typed::string($importedFrom['provider']),
            providerMessageId: null === $importedFrom ? null : Typed::stringOrNull($importedFrom['providerMessageId'] ?? null),
            createdByAnAI: Origin::Ai === Documents::originOf($document),
            organizationItself: $organizationItself,
        );
    }
}
