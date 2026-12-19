<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Contact;

use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\FollowUp;
use Prospecter\Core\Prospecting\Domain\Model\Temperature;
use Prospecter\Core\Prospecting\Domain\Repository\ContactFollowUpRepository;
use Prospecter\Core\Prospecting\Domain\Repository\FollowUpRepository;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * Reads how warm the account's relation is with each of its contacts, from their follow-ups. A contact is hot while an
 * opportunity still open names them as its interlocutor. A contact without a follow-up, or another account's contact,
 * has no temperature.
 */
final readonly class ContactTemperatures
{
    public function __construct(private ContactFollowUpRepository $followUps, private FollowUpRepository $organizations)
    {
    }

    /**
     * @param list<string> $personIds
     *
     * @return array<string, Temperature> by person id, in the order asked, with every person asked about
     */
    public function of(AccountId $accountId, array $personIds, \DateTimeImmutable $asOf): array
    {
        $temperatures = array_fill_keys($personIds, Temperature::None);

        foreach ($this->followUps->ofContacts($accountId, array_map(static fn (string $id): ContactId => new ContactId($id), $personIds)) as $followUp) {
            $temperatures[$followUp->contact()->value] = $followUp->temperatureAsOf($asOf);
        }

        return array_replace($temperatures, $this->hotOnes($accountId, $personIds));
    }

    /**
     * @param list<string> $personIds
     *
     * @return array<string, Temperature> the contacts an open opportunity names, by id
     */
    private function hotOnes(AccountId $accountId, array $personIds): array
    {
        $followUps = $this->organizations->ofAccount($accountId);
        $named = array_filter($personIds, static fn (string $id): bool => array_any($followUps, static fn (FollowUp $followUp): bool => $followUp->hasAnOpenOpportunityWith(new ContactId($id))));

        return array_fill_keys($named, Temperature::Hot);
    }
}
