<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\Connectors\Application\AccountClient;
use Prospecter\Core\Connectors\Application\Port\AccountClientsRetriever;
use Prospecter\Core\Connectors\Domain\Model\ClientCredentials;
use Prospecter\Core\Connectors\Domain\Model\MailboxNotifications;
use Prospecter\Core\Connectors\Domain\Model\Provider;
use Prospecter\Core\Connectors\Domain\Model\ProviderClient;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * Reads the clients that the in-memory repository saved, as the adapter reads their items, without their secret.
 */
final readonly class InMemoryAccountClientsRetriever implements AccountClientsRetriever
{
    public function __construct(private InMemoryDatabase $database)
    {
    }

    public function of(AccountId $account): array
    {
        return array_map(self::withoutItsSecret(...), $this->database->clientsOf($account->value));
    }

    public function at(AccountId $account, Provider $provider): ?AccountClient
    {
        return array_find($this->of($account), static fn (AccountClient $client): bool => $provider->value === $client->provider);
    }

    private static function withoutItsSecret(ProviderClient $client): AccountClient
    {
        $state = StateOf::the($client);

        return new AccountClient($state->object('credentials', ClientCredentials::class)->provider->value, $state->object('credentials', ClientCredentials::class)->id, $state->objectOrNull('mailboxNotifications', MailboxNotifications::class)?->topic, $state->objectOrNull('mailboxNotifications', MailboxNotifications::class)?->pushAccount->value);
    }
}
