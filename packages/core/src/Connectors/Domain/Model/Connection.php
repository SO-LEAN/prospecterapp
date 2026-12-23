<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Domain\Model;

use Prospecter\Core\Connectors\Domain\Event\CalendarRecreated;
use Prospecter\Core\Connectors\Domain\Event\Connected;
use Prospecter\Core\Connectors\Domain\Event\ConnectionLost;
use Prospecter\Core\Connectors\Domain\Event\Disconnected;
use Prospecter\Core\Connectors\Domain\Event\MailboxChanged;
use Prospecter\Core\Connectors\Domain\Event\MailboxMessageAdded;
use Prospecter\Core\Connectors\Domain\Event\MailImportLost;
use Prospecter\Core\Connectors\Domain\Event\MailImportStarted;
use Prospecter\Core\Connectors\Domain\Event\MailImportStopped;
use Prospecter\Core\Connectors\Domain\Event\MailWatchRenewed;
use Prospecter\Core\Connectors\Domain\Event\Reconnected;
use Prospecter\Core\Connectors\Domain\Event\VideoCallLinkCreated;
use Prospecter\Core\Connectors\Domain\Exception\AccessRevoked;
use Prospecter\Core\Connectors\Domain\Exception\CalendarGone;
use Prospecter\Core\Connectors\Domain\Exception\CalendarRefusedThePush;
use Prospecter\Core\Connectors\Domain\Exception\HistoryExpired;
use Prospecter\Core\Connectors\Domain\Exception\IncompleteGrant;
use Prospecter\Core\Connectors\Domain\Exception\MailImportNotActive;
use Prospecter\Core\Connectors\Domain\Port\ProviderAccess;
use Prospecter\Core\Connectors\Domain\Port\ProviderCalendar;
use Prospecter\Core\Connectors\Domain\Port\ProviderMailbox;
use Prospecter\Core\Connectors\Domain\Rule\LiveConnection;
use Prospecter\Core\SharedKernel\Domain\Contact\Email;
use Prospecter\Core\SharedKernel\Domain\Event\RecordsEvents;
use Prospecter\Core\SharedKernel\Domain\Event\ReleasesEvents;
use Prospecter\Core\SharedKernel\Domain\Gesture\Gesture;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

final class Connection implements ReleasesEvents
{
    use RecordsEvents;

    /** A reading lists at most this many messages, so that their events fit in one write (ADR 0154). */
    private const int MOST_MESSAGES_BY_HISTORY = 500;
    private const int MOST_MESSAGES_BY_DATE = 1000;
    private const int MOST_MESSAGES_CAUGHT_UP = 200;

    private ConnectionState $state = ConnectionState::Connected;
    private ?string $calendar = null;
    private MailImport $mailImport = MailImport::Off;
    private ?string $historyId = null;
    private ?\DateTimeImmutable $watchExpiresAt = null;
    private ?string $notifiedHistoryId = null;
    private ?\DateTimeImmutable $lastNotifiedAt = null;
    private ?\DateTimeImmutable $historyReadAt = null;
    private \DateTimeImmutable $modifiedAt;

    private function __construct(
        private readonly MemberId $member,
        private readonly AccountId $accountId,
        private readonly Provider $provider,
        private Email $externalAccount,
        private RefreshToken $refreshToken,
        private string $clientId,
        private \DateTimeImmutable $connectedAt,
    ) {
        $this->modifiedAt = $connectedAt;
    }

    /**
     * @throws IncompleteGrant
     */
    public static function establish(Gesture $gesture, ClientCredentials $client, Grant $grant): self
    {
        self::ensureComplete($grant);
        $connection = new self($gesture->by, $gesture->accountId, $client->provider, $grant->account, $grant->refreshToken, $client->id, $gesture->at);
        $connection->recordThat(new Connected($gesture->accountId, $gesture->by, $gesture->at));

        return $connection;
    }

    private static function ensureComplete(Grant $grant): void
    {
        if (!$grant->grants(Scope::Calendar)) {
            throw IncompleteGrant::ofTheCalendar();
        }
    }

    /**
     * A former access to another account is revoked, because the provider would keep it otherwise. A former access to
     * the same account stays: Google revokes the account's whole grant with one token, so the new token would go too.
     *
     * @throws IncompleteGrant
     */
    public function renew(Grant $grant, ClientCredentials $client, ProviderAccess $access, \DateTimeImmutable $at): void
    {
        self::ensureComplete($grant);
        $this->forgetTheMailImportOfAnotherAccount($grant->account, $at);
        $this->revokeTheAccessToAnotherAccount($grant->account, $access);
        $this->externalAccount = $grant->account;
        $this->refreshToken = $grant->refreshToken;
        $this->clientId = $client->id;
        $this->state = ConnectionState::Connected;
        $this->connectedAt = $this->modifiedAt = $at;
        $this->recordThat(new Reconnected($this->accountId, $this->member, $at));
    }

    /**
     * The former mailbox's watch is not stopped: it expires within its week (ADR 0154).
     */
    private function forgetTheMailImportOfAnotherAccount(Email $account, \DateTimeImmutable $at): void
    {
        if (MailImport::Off === $this->mailImport || $account->equals($this->externalAccount)) {
            return;
        }

        $this->forgetTheMailImport($at);
    }

    private function revokeTheAccessToAnotherAccount(Email $account, ProviderAccess $access): void
    {
        if (!$account->equals($this->externalAccount)) {
            $access->revoke($this->provider, $this->refreshToken);
        }
    }

    /**
     * A token is valid only with the client it was granted to. So another client makes the member connect again.
     */
    public function check(ClientCredentials $client, ProviderAccess $access, \DateTimeImmutable $at): void
    {
        if (ConnectionState::Connected !== $this->state || $this->isStillGrantedBy($client, $access)) {
            return;
        }

        $this->lose($at);
    }

    private function lose(\DateTimeImmutable $at): void
    {
        $this->state = ConnectionState::ToReconnect;
        $this->modifiedAt = $at;
        $this->recordThat(new ConnectionLost($this->accountId, $this->member, $at));
    }

    private function isStillGrantedBy(ClientCredentials $client, ProviderAccess $access): bool
    {
        return $client->id === $this->clientId && $access->stillGrants($client, $this->refreshToken);
    }

    /**
     * @throws CalendarRefusedThePush
     */
    public function push(CalendarEvent $event, ClientCredentials $client, ProviderCalendar $calendars, \DateTimeImmutable $at): void
    {
        $this->reachTheCalendar($client, $at, function () use ($event, $client, $calendars, $at): void {
            $this->tellTheLinkCreated($event, $this->put($event, $client, $calendars, $at), $at);
        });
    }

    /**
     * @return string|null the link that the provider created for the event
     *
     * @throws AccessRevoked|CalendarRefusedThePush
     */
    private function put(CalendarEvent $event, ClientCredentials $client, ProviderCalendar $calendars, \DateTimeImmutable $at): ?string
    {
        try {
            return $calendars->put($client, $this->refreshToken, $this->calendarIn($calendars, $client, $at), $event);
        } catch (CalendarGone) {
            $this->calendar = null;
            $link = $calendars->put($client, $this->refreshToken, $this->calendarIn($calendars, $client, $at), $event);
            $this->recordThat(new CalendarRecreated($this->accountId, $this->member, $at));

            return $link;
        }
    }

    private function tellTheLinkCreated(CalendarEvent $event, ?string $link, \DateTimeImmutable $at): void
    {
        if (null !== $link) {
            $this->recordThat(new VideoCallLinkCreated($this->accountId, $this->member, $event->exchange, $link, $at));
        }
    }

    /**
     * @throws CalendarRefusedThePush
     */
    public function withdraw(ExchangeId $exchange, ClientCredentials $client, ProviderCalendar $calendars, \DateTimeImmutable $at): void
    {
        $this->takeOut($client, $at, static fn (RefreshToken $token, string $calendar) => $calendars->remove($client, $token, $calendar, $exchange));
    }

    /**
     * Unlike `withdraw()`, this makes the provider tell the event's guest that it is cancelled.
     *
     * @throws CalendarRefusedThePush
     */
    public function cancel(ExchangeId $exchange, ClientCredentials $client, ProviderCalendar $calendars, \DateTimeImmutable $at): void
    {
        $this->takeOut($client, $at, static fn (RefreshToken $token, string $calendar) => $calendars->cancel($client, $token, $calendar, $exchange));
    }

    /**
     * @param \Closure(RefreshToken, string): void $removal
     *
     * @throws CalendarRefusedThePush
     */
    private function takeOut(ClientCredentials $client, \DateTimeImmutable $at, \Closure $removal): void
    {
        $calendar = $this->calendar;
        if (null === $calendar) {
            return;
        }

        $this->reachTheCalendar($client, $at, function () use ($removal, $calendar): void {
            try {
                $removal($this->refreshToken, $calendar);
            } catch (CalendarGone) {
                $this->calendar = null;
            }
        });
    }

    private function calendarIn(ProviderCalendar $calendars, ClientCredentials $client, \DateTimeImmutable $at): string
    {
        if (null === $this->calendar) {
            $this->calendar = $calendars->create($client, $this->refreshToken);
            $this->modifiedAt = $at;
        }

        return $this->calendar;
    }

    /**
     * @param \Closure(): void $call
     */
    private function reachTheCalendar(ClientCredentials $client, \DateTimeImmutable $at, \Closure $call): void
    {
        if (ConnectionState::Connected !== $this->state) {
            return;
        }

        if ($client->id !== $this->clientId) {
            $this->lose($at);

            return;
        }

        try {
            $call();
        } catch (AccessRevoked) {
            $this->lose($at);
        }
    }

    /**
     * @throws AccessRevoked
     */
    public function importMail(ClientCredentials $client, MailboxNotifications $notifications, ProviderMailbox $mailbox, \DateTimeImmutable $at): void
    {
        $watch = $mailbox->watch($client, $this->refreshToken, $notifications->topic);
        $this->mailImport = MailImport::Active;
        $this->historyId = $watch->historyId;
        $this->watchExpiresAt = $watch->expiresAt;
        $this->historyReadAt = $this->modifiedAt = $at;
        $this->recordThat(new MailImportStarted($this->accountId, $this->member, $at));
    }

    public function renewMailWatch(ProviderClient $client, ProviderMailbox $mailbox, \DateTimeImmutable $at): void
    {
        $notifications = $client->mailboxNotifications();
        if (!$this->importsMail() || null === $notifications) {
            return;
        }

        try {
            $this->watchExpiresAt = $mailbox->watch($client->credentials(), $this->refreshToken, $notifications->topic)->expiresAt;
            $this->modifiedAt = $at;
            $this->recordThat(new MailWatchRenewed($this->accountId, $this->member, $at));
        } catch (AccessRevoked) {
            $this->loseTheMailImport($at);
        }
    }

    /**
     * The notifications may arrive in any order, so the connection keeps the furthest history point (ADR 0154).
     */
    public function noteMailboxChange(string $historyId, \DateTimeImmutable $at): void
    {
        if (!$this->importsMail()) {
            return;
        }

        $this->notifiedHistoryId = self::furthest($this->notifiedHistoryId, $historyId);
        $this->lastNotifiedAt = $this->modifiedAt = $at;
        $this->recordThat(new MailboxChanged($this->accountId, $this->member, $at));
    }

    /**
     * A mailbox's history points are numbers that grow with its changes. They can be longer than an integer.
     */
    private static function furthest(?string $known, string $notified): string
    {
        return null === $known || strlen($notified) > strlen($known) || (strlen($notified) === strlen($known) && strcmp($notified, $known) > 0) ? $notified : $known;
    }

    /**
     * A reading that stops before the end keeps the moment of the last complete reading. If the history expires in the
     * meantime, the next reading then resumes from before the first unread message (ADR 0154).
     */
    public function readMailboxHistory(Member $reader, ClientCredentials $client, ProviderMailbox $mailbox, \DateTimeImmutable $at): void
    {
        if (!$this->importsMail()) {
            return;
        }

        if (!$reader->managesPersonalData) {
            $this->stopMailImport($client, $mailbox, $at);

            return;
        }

        try {
            $changes = $this->changesOf($client, $mailbox);
        } catch (AccessRevoked) {
            $this->loseTheMailImport($at);

            return;
        }

        foreach ($changes->messageIds as $messageId) {
            $this->recordThat(new MailboxMessageAdded($this->accountId, $this->member, $messageId, $at));
        }

        $this->historyId = $changes->historyId;
        $this->historyReadAt = $changes->complete ? $at : $this->historyReadAt;
        $this->modifiedAt = $at;
    }

    /**
     * @throws AccessRevoked
     */
    private function changesOf(ClientCredentials $client, ProviderMailbox $mailbox): MailboxChanges
    {
        try {
            return $mailbox->messagesAddedSince($client, $this->refreshToken, (string) $this->historyId, self::MOST_MESSAGES_BY_HISTORY);
        } catch (HistoryExpired) {
            return $mailbox->messagesExchangedAfter($client, $this->refreshToken, $this->historyReadAt ?? $this->connectedAt, self::MOST_MESSAGES_BY_DATE);
        }
    }

    /**
     * @throws MailImportNotActive
     */
    public function catchUpMailHistory(MailHistory $history, ClientCredentials $client, ProviderMailbox $mailbox, \DateTimeImmutable $at): void
    {
        if (!$this->importsMail()) {
            throw MailImportNotActive::toCatchUp();
        }

        try {
            $messageIds = $mailbox->messagesExchangedWith($client, $this->refreshToken, $history->correspondent, $history->period->since($at), self::MOST_MESSAGES_CAUGHT_UP);
        } catch (AccessRevoked) {
            $this->loseTheMailImport($at);

            return;
        }

        foreach ($messageIds as $messageId) {
            $this->recordThat(new MailboxMessageAdded($this->accountId, $this->member, $messageId, $at));
        }
    }

    /**
     * A refused access returns none and keeps the import active: the next history reading leaves it to reconnect.
     */
    public function mailOf(string $messageId, ClientCredentials $client, ProviderMailbox $mailbox): ?MailboxMail
    {
        if (!$this->importsMail()) {
            return null;
        }

        try {
            return $mailbox->message($client, $this->refreshToken, $messageId);
        } catch (AccessRevoked) {
            return null;
        }
    }

    /**
     * Each attachment is uploaded once for each correspondent (ADR 0182).
     *
     * @return list<list<string>> each attachment's uploads, in the attachments' order
     *
     * @throws AccessRevoked
     */
    public function depositAttachmentsOf(MailboxMail $mail, int $correspondents, ClientCredentials $client, ProviderMailbox $mailbox): array
    {
        return array_map(fn (MailboxAttachment $attachment): array => $mailbox->depositAttachment($client, $this->refreshToken, $mail->providerId, $attachment, $correspondents), $mail->attachmentsToImport());
    }

    public function mailbox(): Email
    {
        return $this->externalAccount;
    }

    private function loseTheMailImport(\DateTimeImmutable $at): void
    {
        $this->mailImport = MailImport::ToReconnect;
        $this->modifiedAt = $at;
        $this->recordThat(new MailImportLost($this->accountId, $this->member, $at));
    }

    /**
     * Without a client, the provider is not asked: the watch expires within its week.
     */
    public function stopMailImport(?ClientCredentials $client, ProviderMailbox $mailbox, \DateTimeImmutable $at): void
    {
        if (MailImport::Off === $this->mailImport) {
            return;
        }

        if (null !== $client) {
            $mailbox->stop($client, $this->refreshToken);
        }

        $this->forgetTheMailImport($at);
    }

    private function forgetTheMailImport(\DateTimeImmutable $at): void
    {
        $this->mailImport = MailImport::Off;
        $this->historyId = $this->notifiedHistoryId = null;
        $this->watchExpiresAt = $this->lastNotifiedAt = $this->historyReadAt = null;
        $this->modifiedAt = $at;
        $this->recordThat(new MailImportStopped($this->accountId, $this->member, $at));
    }

    public function disconnect(ProviderAccess $access, \DateTimeImmutable $at): void
    {
        $access->revoke($this->provider, $this->refreshToken);
        $this->recordThat(new Disconnected($this->accountId, $this->member, $at));
    }

    private function importsMail(): bool
    {
        return $this->mailImport->isActive();
    }

    public function isConnected(): bool
    {
        return LiveConnection::is($this->state);
    }

    /**
     * A connection connected again is another connection.
     */
    public function isTheSameAs(self $other): bool
    {
        return $this->member->equals($other->member) && $this->connectedAt == $other->connectedAt;
    }

    public function member(): MemberId
    {
        return $this->member;
    }

    public function provider(): Provider
    {
        return $this->provider;
    }
}
