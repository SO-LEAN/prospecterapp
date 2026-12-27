<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\Connectors\Application\Port\MailImportsRetriever;
use Prospecter\Core\Connectors\Domain\Model\Connection;
use Prospecter\Core\Connectors\Domain\Model\MailImport;
use Prospecter\Core\Connectors\Domain\Model\Provider;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * Reads the connections that the in-memory repository saved, as the adapter reads the keys of the connections that
 * import the mail, and a member's connection. Google is the only provider, so a member's connection is the one at the
 * provider asked.
 */
final readonly class InMemoryMailImportsRetriever implements MailImportsRetriever
{
    public function __construct(private InMemoryDatabase $database)
    {
    }

    public function active(): array
    {
        $importing = array_filter($this->database->connections(), static fn (Connection $connection): bool => MailImport::Active === StateOf::the($connection)->object('mailImport', MailImport::class));

        return array_values(array_map(static fn (Connection $connection): string => $connection->member()->value, $importing));
    }

    public function of(MemberId $member, Provider $provider): MailImport
    {
        $connection = $this->database->connectionsOf($member->value)[0] ?? null;

        return null === $connection ? MailImport::Off : StateOf::the($connection)->object('mailImport', MailImport::class);
    }
}
