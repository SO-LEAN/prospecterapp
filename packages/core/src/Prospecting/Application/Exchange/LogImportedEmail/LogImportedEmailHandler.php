<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Exchange\LogImportedEmail;

use Prospecter\Core\Prospecting\Application\Port\PrivateStorage;
use Prospecter\Core\Prospecting\Domain\Exception\AttachmentTooHeavy;
use Prospecter\Core\Prospecting\Domain\Exception\ContactToAttachOfAnother;
use Prospecter\Core\Prospecting\Domain\Exception\ExchangeAlreadyNoted;
use Prospecter\Core\Prospecting\Domain\Exception\ExchangeErasedBefore;
use Prospecter\Core\Prospecting\Domain\Exception\UnknownContact;
use Prospecter\Core\Prospecting\Domain\Exception\UnknownOrganization;
use Prospecter\Core\Prospecting\Domain\Exception\UnknownUpload;
use Prospecter\Core\Prospecting\Domain\Model\Attachment;
use Prospecter\Core\Prospecting\Domain\Model\AttachmentId;
use Prospecter\Core\Prospecting\Domain\Model\Channel;
use Prospecter\Core\Prospecting\Domain\Model\ContactCorrespondent;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\Direction;
use Prospecter\Core\Prospecting\Domain\Model\Exchange;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeFacts;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeId;
use Prospecter\Core\Prospecting\Domain\Model\ImportedEmail;
use Prospecter\Core\Prospecting\Domain\Model\Noting;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationCorrespondent;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Model\Prospector;
use Prospecter\Core\Prospecting\Domain\Port\Prospectors;
use Prospecter\Core\Prospecting\Domain\Repository\ExchangeRepository;
use Prospecter\Core\Prospecting\Domain\Repository\OrganizationRepository;
use Prospecter\Core\Prospecting\Domain\Rule\AttachmentLeftOut;
use Prospecter\Core\Prospecting\Domain\Service\ContactOrganizations;
use Prospecter\Core\Prospecting\Domain\Service\NotedOnce;
use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;
use Prospecter\Core\SharedKernel\Application\Handler\PublishesEvents;
use Prospecter\Core\SharedKernel\Application\Port\Events;
use Prospecter\Core\SharedKernel\Domain\Gesture\Gesture;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Prospecter\Core\SharedKernel\Domain\Language\Language;

final readonly class LogImportedEmailHandler implements CommandHandler
{
    use PublishesEvents;

    public function __construct(
        private ExchangeRepository $exchanges,
        private OrganizationRepository $organizations,
        private Prospectors $prospectors,
        private ContactOrganizations $contactOrganizations,
        private NotedOnce $notedOnce,
        private PrivateStorage $privateStorage,
        private Events $events,
    ) {
    }

    public function __invoke(LogImportedEmail $email): void
    {
        $prospector = $this->prospectors->prospectorFrom(new MemberId($email->memberId));
        $correspondent = null === $email->contactId ? new OrganizationId((string) $email->organizationId) : new ContactId($email->contactId);
        $id = ExchangeId::ofImportedEmail($prospector->accountId, $email->emailId, $correspondent);
        [$attachments, $leftOut] = $this->attachmentsOf($email, $id);
        $exchange = $this->exchangeWith($correspondent, $id, $prospector, $email, self::factsOf($email, $leftOut, $prospector->language));
        if (null === $exchange || $this->wasNotedBefore($exchange)) {
            return;
        }

        foreach ($attachments as $attachment) {
            $exchange->importAttachment($attachment, by: $prospector->id, at: $email->executedAt);
        }
        $this->exchanges->save($exchange);
        $this->publishWhatHappenedTo($exchange);
    }

    /**
     * @return array{list<Attachment>, list<array{name: string, size: int}>} the files it brings, and those it cannot
     *                                                                       bring (ADR 0077, 0182)
     */
    private function attachmentsOf(LogImportedEmail $email, ExchangeId $exchange): array
    {
        $attachments = [];
        $leftOut = $email->attachmentsLeftOut;
        foreach ($email->attachments as $attachment) {
            $joined = count($attachments) < Exchange::MOST_ATTACHMENTS ? $this->joined($attachment, $exchange) : null;
            if (null === $joined) {
                $leftOut[] = ['name' => $attachment['name'], 'size' => $attachment['size']];
                continue;
            }
            $attachments[] = $joined;
        }

        return [$attachments, $leftOut];
    }

    /**
     * @param array{upload: string, name: string, size: int} $attachment
     */
    private function joined(array $attachment, ExchangeId $exchange): ?Attachment
    {
        try {
            $upload = $this->privateStorage->uploaded($attachment['upload']);

            return new Attachment(AttachmentId::ofImportedEmail($exchange, $attachment['upload']), $attachment['name'], $upload->size, $upload->mediaType, $attachment['upload']);
        } catch (UnknownUpload|AttachmentTooHeavy) {
            return null;
        }
    }

    /**
     * An e-mail is logged once in its account, even once erased (ADR 0166).
     */
    private function wasNotedBefore(Exchange $exchange): bool
    {
        try {
            $this->notedOnce->ensureFirst($exchange);

            return false;
        } catch (ExchangeAlreadyNoted|ExchangeErasedBefore) {
            return true;
        }
    }

    private function exchangeWith(ContactId|OrganizationId $correspondent, ExchangeId $id, Prospector $prospector, LogImportedEmail $email, ExchangeFacts $facts): ?Exchange
    {
        try {
            return $correspondent instanceof ContactId
                ? $this->withAContact($id, $correspondent, $prospector, $email, $facts)
                : $this->withTheOrganization($id, $correspondent, $prospector, $email, $facts);
        } catch (UnknownContact|ContactToAttachOfAnother|UnknownOrganization) {
            return null;
        }
    }

    private function withAContact(ExchangeId $id, ContactId $contact, Prospector $prospector, LogImportedEmail $email, ExchangeFacts $facts): Exchange
    {
        return Exchange::noted(
            new Gesture($prospector->accountId, $prospector->id, $email->executedAt),
            $id,
            new ContactCorrespondent($contact, $this->contactOrganizations->keepersOf($contact, $prospector)),
            Noting::imported($facts, self::importedFrom($email)),
        );
    }

    private function withTheOrganization(ExchangeId $id, OrganizationId $organizationId, Prospector $prospector, LogImportedEmail $email, ExchangeFacts $facts): Exchange
    {
        $organization = $this->organizations->get($organizationId);

        return Exchange::noted(
            new Gesture($organization->accountId(), $prospector->id, $email->executedAt),
            $id,
            new OrganizationCorrespondent($organization->id()),
            Noting::imported($facts, self::importedFrom($email)),
        );
    }

    /**
     * @param list<array{name: string, size: int}> $leftOut
     */
    private static function factsOf(LogImportedEmail $email, array $leftOut, Language $language): ExchangeFacts
    {
        $mentions = array_map(static fn (array $attachment): string => "\n".AttachmentLeftOut::mention($attachment['name'], $attachment['size'], $language), $leftOut);

        return new ExchangeFacts(Channel::Email, Direction::from($email->direction), $email->exchangedAt, sprintf("%s\n\n%s", $email->subject, $email->text).implode('', $mentions));
    }

    private static function importedFrom(LogImportedEmail $email): ImportedEmail
    {
        return new ImportedEmail($email->provider, $email->emailId, $email->providerMessageId);
    }
}
