<?php

declare(strict_types=1);

namespace App\Connectors\Persistence;

use App\Shared\Persistence\Table;
use App\Shared\Typed;
use Prospecter\Core\Connectors\Application\AccountClient;
use Prospecter\Core\Connectors\Application\Port\AccountClientsRetriever;
use Prospecter\Core\Connectors\Domain\Model\Provider;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Reads an account's clients from their items alone, without their secrets.
 */
final readonly class DynamoAccountClientsRetriever implements AccountClientsRetriever
{
    public function __construct(#[Target] private Table $connectorsTable)
    {
    }

    public function of(AccountId $account): array
    {
        return array_map(self::clientOf(...), Typed::documents(array_column($this->connectorsTable->query(ConnectorsKeys::account($account->value)), 'client')));
    }

    public function at(AccountId $account, Provider $provider): ?AccountClient
    {
        $item = $this->connectorsTable->item(ConnectorsKeys::account($account->value), ConnectorsKeys::client($provider->value));

        return null === $item ? null : self::clientOf(Typed::document($item['client']));
    }

    /**
     * @param array<string, mixed> $client
     */
    private static function clientOf(array $client): AccountClient
    {
        return new AccountClient(Typed::string($client['provider']), Typed::string($client['clientId']), Typed::stringOrNull($client['mailboxTopic'] ?? null), Typed::stringOrNull($client['mailboxPushAccount'] ?? null));
    }
}
