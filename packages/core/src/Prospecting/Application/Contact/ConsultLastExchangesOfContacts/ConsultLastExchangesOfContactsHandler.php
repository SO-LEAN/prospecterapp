<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Contact\ConsultLastExchangesOfContacts;

use Prospecter\Core\Prospecting\Domain\Model\ContactFollowUp;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Port\Prospectors;
use Prospecter\Core\Prospecting\Domain\Repository\ContactFollowUpRepository;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * Reads the follow-ups of the reader's account, so another account's contact has no last exchange.
 */
final readonly class ConsultLastExchangesOfContactsHandler implements QueryHandler
{
    public function __construct(private ContactFollowUpRepository $followUps, private Prospectors $prospectors)
    {
    }

    public function __invoke(ConsultLastExchangesOfContacts $query, ConsultLastExchangesOfContactsOutput $output): void
    {
        $prospector = $this->prospectors->prospectorFrom(new MemberId($query->prospectorId));
        $followUps = $this->followUps->ofContacts($prospector->accountId, array_map(static fn (string $id): ContactId => new ContactId($id), $query->personIds));
        $lastExchanges = array_fill_keys($query->personIds, null);

        foreach ($followUps as $followUp) {
            $lastExchanges[$followUp->contact()->value] = self::lastExchangeOf($followUp);
        }

        $output->present($lastExchanges);
    }

    private static function lastExchangeOf(ContactFollowUp $followUp): ?LastExchangeWithContact
    {
        $milestone = $followUp->lastExchange();

        return null === $milestone ? null : new LastExchangeWithContact($milestone->at, $milestone->channel->value);
    }
}
