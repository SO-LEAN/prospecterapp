<?php

declare(strict_types=1);

namespace Tests\Core\Acceptance;

use Prospecter\Core\Accounts\Contract\Event\AccountOpened;
use Prospecter\Core\SharedKernel\Application\Handler\Policy;

/**
 * Another context's policy on an account's opening. It sends one command per organization to prospect, keyed by the
 * organization's identity, as a policy that changes several aggregates does.
 */
final readonly class ProspectEachOnTheOpening implements Policy
{
    /**
     * @param array<string, string> $names each organization's name, by its identity
     */
    public function __construct(private array $names)
    {
    }

    /**
     * @return array<string, ProspectOnTheOpening>
     */
    public function __invoke(AccountOpened $event): array
    {
        $commands = [];

        foreach ($this->names as $id => $name) {
            $commands[$id] = new ProspectOnTheOpening($event->accountId, $event->founderId, $id, $name, $event->occurredAt);
        }

        return $commands;
    }
}
