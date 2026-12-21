<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\Prospecting\Application\Exchange\ViewExchange\AttachmentDetail;
use Prospecter\Core\Prospecting\Application\Exchange\ViewExchange\ExchangeDetail;
use Prospecter\Core\Prospecting\Application\OrganizationSheet;
use Prospecter\Core\Prospecting\Application\Port\ExchangeDetailRetriever;
use Prospecter\Core\Prospecting\Domain\Exception\UnknownExchange;
use Prospecter\Core\Prospecting\Domain\Exception\UnknownOrganization;
use Prospecter\Core\Prospecting\Domain\Model\Attachment;
use Prospecter\Core\Prospecting\Domain\Model\CampaignId;
use Prospecter\Core\Prospecting\Domain\Model\Cancellation;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\ContactPresence;
use Prospecter\Core\Prospecting\Domain\Model\Correction;
use Prospecter\Core\Prospecting\Domain\Model\Exchange;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeFacts;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeId;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeStatus;
use Prospecter\Core\Prospecting\Domain\Model\ImportedEmail;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Model\Prospector;
use Prospecter\Core\Prospecting\Domain\Rule\ExchangeConformity;
use Prospecter\Core\Prospecting\Domain\Rule\ExchangeReading;
use Prospecter\Core\SharedKernel\Domain\Gesture\Origin;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * Reads the exchanges that the in-memory repository saved, as the adapter reads the table's items.
 */
final readonly class InMemoryExchangeDetailRetriever implements ExchangeDetailRetriever
{
    public function __construct(private InMemoryDatabase $database, private InMemoryOrganizationSheetRetriever $organizationSheets)
    {
    }

    public function get(ExchangeId $id, Prospector $reader): ExchangeDetail
    {
        $exchange = $this->database->exchange((string) $id) ?? throw UnknownExchange::identifiedBy($id);
        $state = StateOf::the($exchange);
        $facts = $state->object('facts', ExchangeFacts::class);
        $correction = $state->objectOrNull('lastCorrection', Correction::class);
        $redacted = $state->objectOrNull('redacted', Correction::class);
        $contactForgotten = $state->bool('contactForgotten');
        $attachments = $exchange->attachments();
        $read = ExchangeReading::readsTheAttachments($reader) ? $attachments : [];
        $attachmentsToRedact = ExchangeConformity::areAttachmentsToRedact($contactForgotten);

        return new ExchangeDetail(
            id: $exchange->id()->value,
            accountId: $exchange->accountId()->value,
            personId: $state->objectOrNull('contact', ContactId::class)?->value,
            contactPresence: ContactPresence::ofTheContact(null !== $state->objectOrNull('contact', ContactId::class), $contactForgotten)?->value,
            channel: $facts->channel->value,
            direction: $facts->direction->value,
            occurredAt: $facts->occurredAt,
            status: $state->object('status', ExchangeStatus::class)->value,
            canceller: $state->objectOrNull('cancellation', Cancellation::class)?->canceller?->value,
            durationInMinutes: $facts->duration?->minutes,
            text: $facts->text,
            place: $facts->place,
            link: $facts->link?->url,
            linkAwaited: Exchange::awaitsALink($facts->linkRequested, $state->object('status', ExchangeStatus::class)),
            textFlagged: ExchangeReading::isTextFlagged(null !== $facts->text, $reader),
            textToRedact: ExchangeConformity::isTextToRedact(null !== $facts->text, $contactForgotten, null !== $redacted),
            toRedact: ExchangeConformity::isToRedact($contactForgotten, null !== $redacted, [] !== $attachments),
            organizationIds: array_map(static fn (OrganizationId $organization): string => $organization->value, $state->listOf('keptFor', OrganizationId::class)),
            createdBy: $state->object('createdBy', MemberId::class)->value,
            createdAt: $state->object('createdAt', \DateTimeImmutable::class),
            correctedBy: $correction?->by->value,
            correctedAt: $correction?->at,
            redactedBy: $redacted?->by->value,
            redactedAt: $redacted?->at,
            attachments: array_map(static fn (Attachment $attachment): AttachmentDetail => new AttachmentDetail($attachment->id->value, $attachment->name, $attachment->size, $attachment->mediaType, $attachmentsToRedact), $read),
            hiddenAttachments: count($attachments) - count($read),
            campaignId: $state->objectOrNull('campaign', CampaignId::class)?->value,
            bookedByLink: $state->bool('bookedByLink'),
            importedFrom: $state->objectOrNull('importedFrom', ImportedEmail::class)?->provider,
            providerMessageId: $state->objectOrNull('importedFrom', ImportedEmail::class)?->providerMessageId,
            createdByAnAI: Origin::Ai === $state->object('origin', Origin::class),
            organizationItself: $this->organizationItselfOf($exchange),
        );
    }

    /**
     * An exchange without a contact is held with the organization itself, read without it once it is no longer known.
     */
    private function organizationItselfOf(Exchange $exchange): ?OrganizationSheet
    {
        $state = StateOf::the($exchange);

        if (null !== $state->objectOrNull('contact', ContactId::class)) {
            return null;
        }

        try {
            return $this->organizationSheets->get($state->listOf('keptFor', OrganizationId::class)[0]);
        } catch (UnknownOrganization) {
            return null;
        }
    }
}
