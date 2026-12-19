<?php

declare(strict_types=1);

namespace App\Contacts;

use App\Contacts\Resource\ColleagueResource;
use App\PersonalData\Resource\PersonNameResource;
use Prospecter\Core\Accounts\Application\Member\ConsultMyTeam\ConsultMyTeam;
use Prospecter\Core\Accounts\Application\Member\ConsultMyTeam\KeptTeam;
use Prospecter\Core\Accounts\Application\Member\Teammate;
use Prospecter\Core\PersonalData\Application\Person\ConsultPersons\ConsultPersons;
use Prospecter\Core\PersonalData\Application\Person\ConsultPersons\KeptPersons;
use Prospecter\Core\PersonalData\Application\PersonCard;
use Prospecter\Core\Prospecting\Application\Contact\ConsultColleaguesToTransferTo\ConsultColleaguesToTransferTo;
use Prospecter\Core\Prospecting\Application\Contact\ConsultColleaguesToTransferTo\KeptColleaguesToTransferTo;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Composes the colleagues a contact to attach may go to (ADR 0217). Accounts lists my team. Prospecting says which of
 * them may receive the contact (ADR 0146). PersonalData names them as I may read them.
 */
final readonly class ColleaguesToTransferToComposition
{
    public function __construct(
        #[Target]
        private QueryHandler $consultMyTeam,
        #[Target]
        private QueryHandler $consultColleaguesToTransferTo,
        #[Target]
        private QueryHandler $consultPersons,
    ) {
    }

    /**
     * @return list<ColleagueResource>
     */
    public function of(string $reader, string $contactId): array
    {
        $personIds = $this->personIdsOfMyTeam($reader);
        $colleagues = new KeptColleaguesToTransferTo();
        $this->consultColleaguesToTransferTo->__invoke(new ConsultColleaguesToTransferTo($reader, $contactId, array_keys($personIds)), $colleagues);
        $profiles = new KeptPersons();
        $this->consultPersons->__invoke(new ConsultPersons($reader, array_map(static fn (string $memberId): string => $personIds[$memberId], $colleagues->memberIds)), $profiles);

        return array_map(static fn (string $memberId): ColleagueResource => self::colleague($memberId, $profiles->persons[$personIds[$memberId]] ?? null), $colleagues->memberIds);
    }

    /**
     * @return array<string, string> the person id of each member of my team, by member id
     */
    private function personIdsOfMyTeam(string $me): array
    {
        $team = new KeptTeam();
        $this->consultMyTeam->__invoke(new ConsultMyTeam($me), $team);

        return array_column(array_map(static fn (Teammate $member): array => [$member->memberId, $member->personId], $team->team->members), 1, 0);
    }

    private static function colleague(string $memberId, ?PersonCard $profile): ColleagueResource
    {
        return new ColleagueResource($memberId, new PersonNameResource($profile?->firstName, $profile?->lastName), $profile?->email);
    }
}
