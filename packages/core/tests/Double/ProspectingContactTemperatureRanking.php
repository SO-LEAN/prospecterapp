<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\PersonalData\Application\Contact\SearchContacts\ByTemperature;
use Prospecter\Core\PersonalData\Application\Port\ContactTemperatureRanking;
use Prospecter\Core\PersonalData\Domain\Model\PersonId;
use Prospecter\Core\Prospecting\Contract\Service\RankContactsByTemperature\KeptRankedContacts;
use Prospecter\Core\Prospecting\Contract\Service\RankContactsByTemperature\RankContactsByTemperature;
use Prospecter\Core\Prospecting\Contract\Service\RankContactsByTemperature\RankContactsByTemperatureService;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * The API's anticorruption adapter, same code: it sees only the service Prospecting publishes.
 */
final readonly class ProspectingContactTemperatureRanking implements ContactTemperatureRanking
{
    public function __construct(private RankContactsByTemperatureService $rankContactsByTemperatureService)
    {
    }

    /**
     * @param list<PersonId> $contacts
     */
    public function rankedAmong(array $contacts, MemberId $reader, ByTemperature $ranking): array
    {
        $kept = new KeptRankedContacts();
        ($this->rankContactsByTemperatureService)(new RankContactsByTemperature(
            memberId: $reader->value,
            asOf: $ranking->asOf,
            personIds: array_map(static fn (PersonId $contact): string => $contact->value, $contacts),
            order: $ranking->order,
            temperatures: $ranking->temperatures,
        ), $kept);

        return array_map(static fn (string $id): PersonId => new PersonId($id), $kept->personIds);
    }
}
