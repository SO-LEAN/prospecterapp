<?php

declare(strict_types=1);

namespace App\Campaigning;

use App\Campaigning\Resource\RecipientListResource;
use App\Campaigning\Resource\RecipientResource;
use App\Contacts\ContactsInList;
use App\Contacts\Resource\ContactInListResource;
use App\Security\IntentLinks;
use App\Shared\Links;
use Prospecter\Core\Campaigns\Application\Recipient\ListCampaignRecipients\ListCampaignRecipients;
use Prospecter\Core\Campaigns\Application\RecipientInSheet;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Symfony\Component\DependencyInjection\Attribute\Target;

final readonly class RecipientsComposition
{
    public function __construct(
        #[Target]
        private QueryHandler $listCampaignRecipients,
        private ContactsInList $contactsInList,
        private Links $links,
        private IntentLinks $intentLinks,
    ) {
    }

    public function read(string $reader, string $campaignId): RecipientListResource
    {
        $presenter = new RecipientListPresenter($this->links, $this->intentLinks);
        $this->listCampaignRecipients->__invoke(new ListCampaignRecipients($reader, $campaignId), $presenter);
        $recipients = $presenter->campaign->recipients;
        $contacts = $this->contactsInList->of($reader, array_map(strval(...), array_keys($recipients)));
        $shown = [];

        foreach ($recipients as $contactId => $recipient) {
            $contact = $contacts[(string) $contactId] ?? null;

            if (self::isShown($recipient, $contact)) {
                $shown[] = new RecipientResource($contact, $recipient->status, $recipient->missed, $recipient->reason, $presenter->links[(string) $contactId]);
            }
        }

        return new RecipientListResource($shown, $presenter->listLinks);
    }

    /**
     * A contact just erased stays a recipient until Campaigns reacts to their erasure: their missing card leaves them out
     * meanwhile (ADR 0217). A recipient that a started campaign keeps as erased has no card (ADR 0145).
     */
    private static function isShown(RecipientInSheet $recipient, ?ContactInListResource $contact): bool
    {
        return $recipient->erased || null !== $contact;
    }
}
