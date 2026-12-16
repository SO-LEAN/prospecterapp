<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Contact\ConsultTemperaturesOfContacts;

use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\FollowUp;
use Prospecter\Core\Prospecting\Domain\Model\Temperature;
use Prospecter\Core\Prospecting\Domain\Port\Prospectors;
use Prospecter\Core\Prospecting\Domain\Repository\ContactFollowUpRepository;
use Prospecter\Core\Prospecting\Domain\Repository\FollowUpRepository;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * Reads the follow-ups of the reader's account. A contact is hot while an opportunity still open names them as its
 * interlocutor. A contact without a follow-up, or another account's contact, has no temperature.
 */
final readonly class ConsultTemperaturesOfContactsHandler implements QueryHandler
{
    public function __construct(private ContactFollowUpRepository $followUps, private FollowUpRepository $organizations, private Prospectors $prospectors)
    {
    }

    public function __invoke(ConsultTemperaturesOfContacts $query, ConsultTemperaturesOfContactsOutput $output): void
    {
        $prospector = $this->prospectors->prospectorFrom(new MemberId($query->prospectorId));
        $temperatures = array_fill_keys($query->personIds, Temperature::None->value);

        foreach ($this->followUps->ofContacts($prospector->accountId, array_map(static fn (string $id): ContactId => new ContactId($id), $query->personIds)) as $followUp) {
            $temperatures[$followUp->contact()->value] = $followUp->temperatureAsOf($query->asOf)->value;
        }

        $output->present(array_replace($temperatures, $this->hotOnes($prospector->accountId, $query->personIds)));
    }

    /**
     * @param list<string> $personIds
     *
     * @return array<string, string> the contacts an open opportunity names, by id
     */
    private function hotOnes(AccountId $accountId, array $personIds): array
    {
        $followUps = $this->organizations->ofAccount($accountId);
        $named = array_filter($personIds, static fn (string $id): bool => array_any($followUps, static fn (FollowUp $followUp): bool => $followUp->hasAnOpenOpportunityWith(new ContactId($id))));

        return array_fill_keys($named, Temperature::Hot->value);
    }
}
