<?php

declare(strict_types=1);

namespace App\Contacts;

use App\Prospecting\Resource\FollowUpExchangeResource;
use Prospecter\Core\Prospecting\Application\Contact\ViewLastExchangesOfContacts\KeptLastExchangesOfContacts;
use Prospecter\Core\Prospecting\Application\Contact\ViewLastExchangesOfContacts\LastExchangeWithContact;
use Prospecter\Core\Prospecting\Application\Contact\ViewLastExchangesOfContacts\ViewLastExchangesOfContacts;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Reads the last exchange held with each contact in Prospecting, in one batch (ADR 0103).
 */
final readonly class LastExchangesOfContacts
{
    public function __construct(#[Target] private QueryHandler $viewLastExchangesOfContacts)
    {
    }

    /**
     * @param list<string> $contactIds
     *
     * @return array<string, FollowUpExchangeResource|null> by contact id
     */
    public function read(string $reader, array $contactIds): array
    {
        $kept = new KeptLastExchangesOfContacts();
        $this->viewLastExchangesOfContacts->__invoke(new ViewLastExchangesOfContacts($reader, $contactIds), $kept);

        return array_map(static fn (?LastExchangeWithContact $lastExchange): ?FollowUpExchangeResource => FollowUpExchangeResource::orNone($lastExchange?->at, $lastExchange?->channel), $kept->lastExchanges);
    }
}
