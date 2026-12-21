<?php

declare(strict_types=1);

namespace Tests\App\Connectors;

use App\Connectors\Persistence\ConnectorsKeys;
use App\Connectors\Persistence\DynamoMailImportsRetriever;
use App\Shared\Typed;
use Prospecter\Core\Connectors\Application\Port\MailImportsRetriever;
use Prospecter\Core\Connectors\Domain\Model\ClientCredentials;
use Prospecter\Core\Connectors\Domain\Model\Connection;
use Prospecter\Core\Connectors\Domain\Model\Grant;
use Prospecter\Core\Connectors\Domain\Model\MailboxNotifications;
use Prospecter\Core\Connectors\Domain\Model\MailImport;
use Prospecter\Core\Connectors\Domain\Model\Provider;
use Prospecter\Core\Connectors\Domain\Model\RefreshToken;
use Prospecter\Core\Connectors\Domain\Model\Scope;
use Prospecter\Core\Connectors\Domain\Port\ProviderMailbox;
use Prospecter\Core\Connectors\Domain\Repository\ConnectionRepository;
use Prospecter\Core\SharedKernel\Domain\Contact\Email;
use Prospecter\Core\SharedKernel\Domain\Gesture\Gesture;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Tests\App\Base\ApiTestCase;
use Tests\App\Double\EmptyMailbox;

/**
 * The imports of the e-mails active in every account, listed under `GSI1` for their daily renewal, and a member's
 * import, read from their connection (ADR 0154).
 */
class DynamoMailImportsRetrieverTest extends ApiTestCase
{
    private const string AT = '2026-10-15 09:00 UTC';

    public function testTheMembersWhoseImportIsActiveAreListed(): void
    {
        $importing = self::aConnection();
        $importing->importMail(self::client(), self::notifications(), self::aMailbox(), new \DateTimeImmutable(self::AT));
        $stopped = self::aConnection();
        $stopped->importMail(self::client(), self::notifications(), self::aMailbox(), new \DateTimeImmutable(self::AT));
        $stopped->stopMailImport(null, self::aMailbox(), new \DateTimeImmutable(self::AT));
        foreach ([$importing, $stopped, self::aConnection()] as $connection) {
            self::service(ConnectionRepository::class)->save($connection);
        }

        $this->assertSame([$importing->member()->value], $this->retriever()->active());
    }

    public function testAMembersImportIsReadFromTheirConnection(): void
    {
        $importing = self::aConnection();
        $importing->importMail(self::client(), self::notifications(), self::aMailbox(), new \DateTimeImmutable(self::AT));
        self::service(ConnectionRepository::class)->save($importing);

        $this->assertSame(MailImport::Active, $this->retriever()->of($importing->member(), Provider::Google));
    }

    public function testAMemberWithoutAConnectionImportsNothing(): void
    {
        $this->assertSame(MailImport::Off, $this->retriever()->of(new MemberId(self::newIdentity()), Provider::Google));
    }

    public function testAConnectionWrittenBeforeTheImportImportsNothing(): void
    {
        $connection = self::aConnection();
        self::service(ConnectionRepository::class)->save($connection);
        $this->writtenBeforeTheImport($connection);

        $this->assertSame(MailImport::Off, $this->retriever()->of($connection->member(), Provider::Google));
    }

    private function retriever(): MailImportsRetriever
    {
        return new DynamoMailImportsRetriever(self::tableOf('connectors'));
    }

    private static function aConnection(): Connection
    {
        $grant = new Grant(new Email('michel@exemple.fr'), new RefreshToken('a-refresh-token'), Scope::Calendar, Scope::Mailbox);

        return Connection::establish(new Gesture(new AccountId(self::newIdentity()), new MemberId(self::newIdentity()), new \DateTimeImmutable(self::AT)), self::client(), $grant);
    }

    private static function client(): ClientCredentials
    {
        return new ClientCredentials(Provider::Google, 'a-client', 'a-secret');
    }

    private static function notifications(): MailboxNotifications
    {
        return new MailboxNotifications('projects/solean/topics/gmail', new Email('push@solean.iam.gserviceaccount.com'));
    }

    private static function aMailbox(): ProviderMailbox
    {
        return new EmptyMailbox();
    }

    /**
     * Its item as written before the members could import their e-mails.
     */
    private function writtenBeforeTheImport(Connection $connection): void
    {
        $item = self::storedItem(self::tableOf('connectors'), ConnectorsKeys::member($connection->member()->value), ConnectorsKeys::connection(Provider::Google->value));
        $document = Typed::document($item['connection']);
        unset($document['mailImport']);
        $item['connection'] = $document;
        self::tableOf('connectors')->batch([$item], []);
    }
}
