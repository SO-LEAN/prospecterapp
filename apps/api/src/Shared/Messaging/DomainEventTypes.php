<?php

declare(strict_types=1);

namespace App\Shared\Messaging;

use Prospecter\Core\Accounts\Domain\Event as Accounts;
use Prospecter\Core\Booking\Domain\Event as Booking;
use Prospecter\Core\Campaigns\Domain\Event as Campaigns;
use Prospecter\Core\Connectors\Domain\Event as Connectors;
use Prospecter\Core\PersonalData\Domain\Event as PersonalData;
use Prospecter\Core\Prospecting\Domain\Event as Prospecting;

/**
 * The domain events. Each one belongs to its context, and no other context reads it (ADR 0046).
 */
final readonly class DomainEventTypes extends EventTypes
{
    protected const array TYPES = [
        'prospecter.accounts.internal' => [
            'AccountIdentityRevised.v1' => Accounts\AccountIdentityRevised::class,
            'AccountLogoChanged.v1' => Accounts\AccountLogoChanged::class,
            'AccountOpened.v1' => Accounts\AccountOpened::class,
            'AccountRelocated.v1' => Accounts\AccountRelocated::class,
            'FounderRegistered.v1' => Accounts\FounderRegistered::class,
            'MemberRegistered.v1' => Accounts\MemberRegistered::class,
            'RemindersChanged.v1' => Accounts\RemindersChanged::class,
        ],
        'prospecter.booking.internal' => [
            'AppointmentForgotten.v1' => Booking\AppointmentForgotten::class,
            'BookingClosed.v1' => Booking\BookingClosed::class,
            'BookingLinkChanged.v1' => Booking\BookingLinkChanged::class,
            'BookingOpened.v1' => Booking\BookingOpened::class,
            'BookingPageSetUp.v1' => Booking\BookingPageSetUp::class,
            'ChannelsOffered.v1' => Booking\ChannelsOffered::class,
            'InactivePeriodAdded.v1' => Booking\InactivePeriodAdded::class,
            'InactivePeriodRemoved.v1' => Booking\InactivePeriodRemoved::class,
            'SlotBooked.v1' => Booking\SlotBooked::class,
            'WindowsSet.v1' => Booking\WindowsSet::class,
        ],
        'prospecter.campaigns.internal' => [
            'CampaignDiscarded.v1' => Campaigns\CampaignDiscarded::class,
            'CampaignErased.v1' => Campaigns\CampaignErased::class,
            'CampaignFrozen.v1' => Campaigns\CampaignFrozen::class,
            'CampaignPrepared.v1' => Campaigns\CampaignPrepared::class,
            'CampaignRecipientsChanged.v1' => Campaigns\CampaignRecipientsChanged::class,
            'CampaignRevised.v1' => Campaigns\CampaignRevised::class,
            'CampaignStarted.v1' => Campaigns\CampaignStarted::class,
            'CampaignStopped.v1' => Campaigns\CampaignStopped::class,
            'ContactTaggingStarted.v1' => Campaigns\ContactTaggingStarted::class,
            'ContactTagsChanged.v1' => Campaigns\ContactTagsChanged::class,
            'ContactTagsForgotten.v1' => Campaigns\ContactTagsForgotten::class,
            'DailyCapSet.v1' => Campaigns\DailyCapSet::class,
            'RecipientDismissed.v1' => Campaigns\RecipientDismissed::class,
            'RecipientExchangeForgotten.v1' => Campaigns\RecipientExchangeForgotten::class,
            'RecipientForgotten.v1' => Campaigns\RecipientForgotten::class,
            'RecipientProcessed.v1' => Campaigns\RecipientProcessed::class,
            'RecipientReopened.v1' => Campaigns\RecipientReopened::class,
            'OrganizationTaggingStarted.v1' => Campaigns\OrganizationTaggingStarted::class,
            'OrganizationTagsChanged.v1' => Campaigns\OrganizationTagsChanged::class,
            'OrganizationTagsForgotten.v1' => Campaigns\OrganizationTagsForgotten::class,
        ],
        'prospecter.connectors.internal' => [
            'Connected.v1' => Connectors\Connected::class,
            'CalendarEntryCreated.v1' => Connectors\CalendarEntryCreated::class,
            'CalendarEntryForgotten.v1' => Connectors\CalendarEntryForgotten::class,
            'ExchangePushed.v1' => Connectors\ExchangePushed::class,
            'PushPostponed.v1' => Connectors\PushPostponed::class,
            'PushRefused.v1' => Connectors\PushRefused::class,
            'CalendarRecreated.v1' => Connectors\CalendarRecreated::class,
            'ConnectionLost.v1' => Connectors\ConnectionLost::class,
            'Disconnected.v1' => Connectors\Disconnected::class,
            'ClientConfigured.v1' => Connectors\ClientConfigured::class,
            'ClientRemoved.v1' => Connectors\ClientRemoved::class,
            'VideoCallLinkCreated.v1' => Connectors\VideoCallLinkCreated::class,
            'MailImportStarted.v1' => Connectors\MailImportStarted::class,
            'MailImportStopped.v1' => Connectors\MailImportStopped::class,
            'MailImportLost.v1' => Connectors\MailImportLost::class,
            'MailWatchRenewed.v1' => Connectors\MailWatchRenewed::class,
            'MailboxMessageAdded.v1' => Connectors\MailboxMessageAdded::class,
            'MailboxChanged.v1' => Connectors\MailboxChanged::class,
        ],
        'prospecter.personal-data.internal' => [
            'BookerIdentified.v1' => PersonalData\BookerIdentified::class,
            'TitleChanged.v1' => PersonalData\TitleChanged::class,
            'ContactCollected.v1' => PersonalData\ContactCollected::class,
            'ContactCompleted.v1' => PersonalData\ContactCompleted::class,
            'ContactForgotten.v1' => PersonalData\ContactForgotten::class,
            'DuplicateSuspected.v1' => PersonalData\DuplicateSuspected::class,
            'DuplicateSuspicionDismissed.v1' => PersonalData\DuplicateSuspicionDismissed::class,
            'DuplicateSuspicionLifted.v1' => PersonalData\DuplicateSuspicionLifted::class,
            'JobTitleChanged.v1' => PersonalData\JobTitleChanged::class,
            'PersonContactDetailsChanged.v1' => PersonalData\PersonContactDetailsChanged::class,
            'PersonPictureChanged.v1' => PersonalData\PersonPictureChanged::class,
            'PersonRenamed.v1' => PersonalData\PersonRenamed::class,
            'ProfileCollected.v1' => PersonalData\ProfileCollected::class,
        ],
        'prospecter.prospecting.internal' => [
            'AttachedToHolding.v1' => Prospecting\AttachedToHolding::class,
            'AttachmentImported.v1' => Prospecting\AttachmentImported::class,
            'AttachmentRemoved.v1' => Prospecting\AttachmentRemoved::class,
            'ContactAdded.v1' => Prospecting\ContactAdded::class,
            'ContactLeftUnattached.v1' => Prospecting\ContactLeftUnattached::class,
            'ContactToAttachAttached.v1' => Prospecting\ContactToAttachAttached::class,
            'ContactToAttachHandedOver.v1' => Prospecting\ContactToAttachHandedOver::class,
            'ContactToAttachMet.v1' => Prospecting\ContactToAttachMet::class,
            'ContactToAttachMetAgain.v1' => Prospecting\ContactToAttachMetAgain::class,
            'ContactDetailsChanged.v1' => Prospecting\ContactDetailsChanged::class,
            'ContactRemoved.v1' => Prospecting\ContactRemoved::class,
            'ContactsLeftWithoutOrganization.v1' => Prospecting\ContactsLeftWithoutOrganization::class,
            'DetachedFromHolding.v1' => Prospecting\DetachedFromHolding::class,
            'ExchangeCancelled.v1' => Prospecting\ExchangeCancelled::class,
            'ExchangeContactForgotten.v1' => Prospecting\ExchangeContactForgotten::class,
            'ExchangeCorrected.v1' => Prospecting\ExchangeCorrected::class,
            'ExchangeErased.v3' => Prospecting\ExchangeErased::class,
            'ExchangeJoinedCampaign.v1' => Prospecting\ExchangeJoinedCampaign::class,
            'ExchangeKeptFor.v1' => Prospecting\ExchangeKeptFor::class,
            'ExchangeLeftWithoutOrganization.v1' => Prospecting\ExchangeLeftWithoutOrganization::class,
            'ExchangeRedacted.v1' => Prospecting\ExchangeRedacted::class,
            'ExchangeMarkedDone.v1' => Prospecting\ExchangeMarkedDone::class,
            'ExchangeMarkedMissed.v1' => Prospecting\ExchangeMarkedMissed::class,
            'ExchangeMoved.v1' => Prospecting\ExchangeMoved::class,
            'ExchangeNoLongerKeptFor.v1' => Prospecting\ExchangeNoLongerKeptFor::class,
            'ExchangeNoted.v1' => Prospecting\ExchangeNoted::class,
            'ExchangePlanned.v1' => Prospecting\ExchangePlanned::class,
            'ExchangeTextCorrected.v1' => Prospecting\ExchangeTextCorrected::class,
            'ExchangeVenueCorrected.v1' => Prospecting\ExchangeVenueCorrected::class,
            'FileAttached.v1' => Prospecting\FileAttached::class,
            'LegalIdentityRevised.v1' => Prospecting\LegalIdentityRevised::class,
            'LogoChanged.v1' => Prospecting\LogoChanged::class,
            'LogoRemoved.v1' => Prospecting\LogoRemoved::class,
            'ObservationsWritten.v1' => Prospecting\ObservationsWritten::class,
            'OrganizationCompleted.v1' => Prospecting\OrganizationCompleted::class,
            'ProspectingStarted.v1' => Prospecting\ProspectingStarted::class,
            'ProspectingStopped.v1' => Prospecting\ProspectingStopped::class,
            'Relocated.v1' => Prospecting\Relocated::class,
            'LocatedAgain.v1' => Prospecting\LocatedAgain::class,
            'DuplicateSuspected.v1' => Prospecting\DuplicateSuspected::class,
            'DuplicateSuspicionLifted.v1' => Prospecting\DuplicateSuspicionLifted::class,
            'DuplicateSuspicionDismissed.v1' => Prospecting\DuplicateSuspicionDismissed::class,
            'ToDoErased.v1' => Prospecting\ToDoErased::class,
            'ToDoKeptFor.v1' => Prospecting\ToDoKeptFor::class,
            'ToDoLeftWithoutOrganization.v1' => Prospecting\ToDoLeftWithoutOrganization::class,
            'ToDoNoLongerKeptFor.v1' => Prospecting\ToDoNoLongerKeptFor::class,
            'ToDoNoted.v1' => Prospecting\ToDoNoted::class,
            'ToDoRevised.v1' => Prospecting\ToDoRevised::class,
            'ToDoTickedOff.v1' => Prospecting\ToDoTickedOff::class,
            'ToDoUnticked.v1' => Prospecting\ToDoUnticked::class,
            'VideoCallLinkReceived.v1' => Prospecting\VideoCallLinkReceived::class,
        ],
    ];

    protected const array FORMER_TYPES = [
        'prospecter.prospecting.internal' => [
            'ExchangeErased.v1' => Prospecting\ExchangeErased::class,
            'ExchangeErased.v2' => Prospecting\ExchangeErased::class,
        ],
    ];
}
