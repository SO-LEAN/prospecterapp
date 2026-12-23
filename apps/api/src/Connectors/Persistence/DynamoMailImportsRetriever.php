<?php

declare(strict_types=1);

namespace App\Connectors\Persistence;

use App\Shared\Persistence\Table;
use App\Shared\Typed;
use Prospecter\Core\Connectors\Application\Port\MailImportsRetriever;
use Prospecter\Core\Connectors\Domain\Model\MailImport;
use Prospecter\Core\Connectors\Domain\Model\Provider;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * It does not restore the connections (ADR 0088, 0154). A connection written before the import imports nothing.
 */
final readonly class DynamoMailImportsRetriever implements MailImportsRetriever
{
    public function __construct(#[Target] private Table $connectorsTable)
    {
    }

    public function active(): array
    {
        return array_map(static fn (array $connection): string => Typed::string($connection['member']), Typed::documents(array_column($this->connectorsTable->query(ConnectorsKeys::MAIL_IMPORTS, Table::BY_GSI1), 'connection')));
    }

    public function of(MemberId $member, Provider $provider): MailImport
    {
        $item = $this->connectorsTable->item(ConnectorsKeys::member($member->value), ConnectorsKeys::connection($provider->value));
        $mailImport = null === $item ? null : Typed::stringOrNull(Typed::document($item['connection'])['mailImport'] ?? null);

        return MailImport::from($mailImport ?? MailImport::Off->value);
    }
}
