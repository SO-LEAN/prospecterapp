<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Contact\ConsultTemperaturesOfContacts;

use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\Temperature;
use Prospecter\Core\Prospecting\Domain\Port\Prospectors;
use Prospecter\Core\Prospecting\Domain\Repository\ContactFollowUpRepository;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * Reads the follow-ups of the reader's account. A contact without one, or another account's contact, has no temperature.
 */
final readonly class ConsultTemperaturesOfContactsHandler implements QueryHandler
{
    public function __construct(private ContactFollowUpRepository $followUps, private Prospectors $prospectors)
    {
    }

    public function __invoke(ConsultTemperaturesOfContacts $query, ConsultTemperaturesOfContactsOutput $output): void
    {
        $prospector = $this->prospectors->prospectorFrom(new MemberId($query->prospectorId));
        $temperatures = array_fill_keys($query->personIds, Temperature::None->value);

        foreach ($this->followUps->ofContacts($prospector->accountId, array_map(static fn (string $id): ContactId => new ContactId($id), $query->personIds)) as $followUp) {
            $temperatures[$followUp->contact()->value] = $followUp->temperatureAsOf($query->asOf)->value;
        }

        $output->present($temperatures);
    }
}
