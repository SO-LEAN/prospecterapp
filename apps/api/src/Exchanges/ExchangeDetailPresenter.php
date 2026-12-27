<?php

declare(strict_types=1);

namespace App\Exchanges;

use App\Contacts\Resource\InterlocutorResource;
use App\Exchanges\Resource\AttachmentLinksResource;
use App\Exchanges\Resource\AttachmentResource;
use App\Exchanges\Resource\ExchangeDetailLinksResource;
use App\Prospecting\Resource\CampaignOfExchangeResource;
use App\Security\IntentLinks;
use App\Security\User;
use App\Shared\Links;
use App\Shared\Resource\LinkResource;
use Prospecter\Core\Prospecting\Application\Exchange\ViewExchange\AttachmentDetail;
use Prospecter\Core\Prospecting\Application\Exchange\ViewExchange\ExchangeDetail;
use Prospecter\Core\Prospecting\Application\Exchange\ViewExchange\ViewExchangeOutput;

final class ExchangeDetailPresenter implements ViewExchangeOutput
{
    /**
     * @var array<string, array{intent: string, route: string, role: ?string}>
     */
    private const array ROUTES = [
        'correctExchange' => ['intent' => 'CorrectExchange', 'route' => 'api_exchanges_correct', 'role' => User::PERSONAL_DATA],
        'correctText' => ['intent' => 'CorrectText', 'route' => 'api_exchanges_correct_text', 'role' => null],
        'correctVenue' => ['intent' => 'CorrectVenue', 'route' => 'api_exchanges_correct_venue', 'role' => null],
        'redact' => ['intent' => 'Redact', 'route' => 'api_exchanges_correct_text', 'role' => null],
        'eraseExchange' => ['intent' => 'EraseExchange', 'route' => 'api_exchanges_erase', 'role' => User::PERSONAL_DATA],
        'attachFile' => ['intent' => 'AttachFile', 'route' => 'api_exchanges_attach_file', 'role' => User::PERSONAL_DATA],
        'markDone' => ['intent' => 'MarkExchangeDone', 'route' => 'api_exchanges_mark_done', 'role' => null],
        'markMissed' => ['intent' => 'MarkExchangeMissed', 'route' => 'api_exchanges_mark_missed', 'role' => null],
        'move' => ['intent' => 'MoveExchange', 'route' => 'api_exchanges_move', 'role' => null],
        'moveBack' => ['intent' => 'MoveExchangeBack', 'route' => 'api_exchanges_move', 'role' => null],
        'cancel' => ['intent' => 'CancelExchange', 'route' => 'api_exchanges_cancel', 'role' => null],
    ];

    private const string GMAIL_MESSAGE = 'https://mail.google.com/mail/#all/%s';

    public private(set) ExchangeDetail $exchange;

    public private(set) ExchangeDetailLinksResource $links;

    /** @var list<AttachmentResource> */
    public private(set) array $attachments = [];

    public private(set) ?CampaignOfExchangeResource $campaign = null;

    /**
     * @var list<string>
     */
    private array $possibleIntents = [];

    /**
     * @param array<string, string> $campaignNames by campaign id
     */
    public function __construct(
        private readonly Links $routes,
        private readonly IntentLinks $intentLinks,
        private readonly array $campaignNames,
        private readonly string $readerId,
        private readonly \DateTimeImmutable $at,
        private readonly ?\DateTimeImmutable $movedFrom = null,
    ) {
    }

    public function present(ExchangeDetail $exchange): void
    {
        $this->exchange = $exchange;
        $this->possibleIntents = $exchange->possibleIntentsFor($this->readerId, $this->at, $this->movedFrom);
        $this->campaign = null === $exchange->campaignId ? null : new CampaignOfExchangeResource($exchange->campaignId, $this->campaignNames[$exchange->campaignId] ?? null);
        $this->attachments = array_map(fn (AttachmentDetail $attachment): AttachmentResource => $this->presentAttachment($exchange, $attachment), $exchange->attachments);
        $this->links = $this->linksOf($exchange);
    }

    private function presentAttachment(ExchangeDetail $exchange, AttachmentDetail $attachment): AttachmentResource
    {
        $ids = ['id' => $exchange->id, 'attachmentId' => $attachment->id];

        return new AttachmentResource($attachment->id, $attachment->name, $attachment->size, $attachment->mediaType, $attachment->toRedact, new AttachmentLinksResource(
            $this->routes->to('api_exchanges_download_attachment', $ids),
            $this->intentLinks->shows('RemoveAttachment', $this->possibleIntents, User::PERSONAL_DATA) ? $this->routes->to('api_exchanges_remove_attachment', $ids) : null,
        ));
    }

    private function linksOf(ExchangeDetail $exchange): ExchangeDetailLinksResource
    {
        $id = ['id' => $exchange->id];
        $granted = array_filter(self::ROUTES, fn (array $link): bool => $this->intentLinks->shows($link['intent'], $this->possibleIntents, $link['role']));

        return new ExchangeDetailLinksResource(
            $this->routes->to('api_exchanges_show', $id),
            $this->cardOf($exchange),
            ...array_map(fn (array $link): LinkResource => $this->routes->to($link['route'], $id), $granted),
            campaign: $this->campaignOf($exchange),
            openInMailbox: $this->openInMailboxOf($exchange),
            openOpportunity: [] === $exchange->organizationIds ? null : $this->routes->to('api_opportunities_open'),
        );
    }

    /**
     * Only those who manage personal data get it (ADR 0174).
     */
    private function openInMailboxOf(ExchangeDetail $exchange): ?LinkResource
    {
        return null === $exchange->providerMessageId || !$this->intentLinks->holds(User::PERSONAL_DATA) ? null : new LinkResource(sprintf(self::GMAIL_MESSAGE, rawurlencode($exchange->providerMessageId)), 'GET');
    }

    /**
     * Only those who read the campaigns get it, while Campaigns still names it (ADR 0152).
     */
    private function campaignOf(ExchangeDetail $exchange): ?LinkResource
    {
        if (null === $exchange->campaignId || !isset($this->campaignNames[$exchange->campaignId]) || !$this->intentLinks->holds(User::PERSONAL_DATA)) {
            return null;
        }

        return $this->routes->to('api_campaigns_show', ['id' => $exchange->campaignId]);
    }

    private function cardOf(ExchangeDetail $exchange): ?LinkResource
    {
        if (null === $exchange->personId) {
            return null === $exchange->organizationItself ? null : $this->routes->to('api_organizations_show', ['id' => $exchange->organizationItself->id]);
        }

        return InterlocutorResource::FORGOTTEN === $exchange->contactPresence ? null : $this->routes->to('api_contacts_show', ['id' => $exchange->personId]);
    }
}
