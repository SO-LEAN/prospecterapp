<?php

declare(strict_types=1);

namespace App\Contacts;

use App\Contacts\Resource\ColleagueResource;
use App\PersonalData\Resource\PersonNameResource;
use Prospecter\Core\Accounts\Application\Member\Teammate;
use Prospecter\Core\Accounts\Application\Member\ViewMyTeam\KeptTeam;
use Prospecter\Core\Accounts\Application\Member\ViewMyTeam\ViewMyTeam;
use Prospecter\Core\PersonalData\Application\Person\ViewPersons\KeptPersons;
use Prospecter\Core\PersonalData\Application\Person\ViewPersons\ViewPersons;
use Prospecter\Core\PersonalData\Application\PersonCard;
use Prospecter\Core\Prospecting\Application\Contact\ViewColleaguesToTransferTo\KeptColleaguesToTransferTo;
use Prospecter\Core\Prospecting\Application\Contact\ViewColleaguesToTransferTo\ViewColleaguesToTransferTo;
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
        private QueryHandler $viewMyTeam,
        #[Target]
        private QueryHandler $viewColleaguesToTransferTo,
        #[Target]
        private QueryHandler $viewPersons,
    ) {
    }

    /**
     * @return list<ColleagueResource>
     */
    public function of(string $reader, string $contactId): array
    {
        $personIds = $this->personIdsOfMyTeam($reader);
        $colleagues = new KeptColleaguesToTransferTo();
        $this->viewColleaguesToTransferTo->__invoke(new ViewColleaguesToTransferTo($reader, $contactId, array_keys($personIds)), $colleagues);
        $profiles = new KeptPersons();
        $this->viewPersons->__invoke(new ViewPersons($reader, array_map(static fn (string $memberId): string => $personIds[$memberId], $colleagues->memberIds)), $profiles);

        return array_map(static fn (string $memberId): ColleagueResource => self::colleague($memberId, $profiles->persons[$personIds[$memberId]] ?? null), $colleagues->memberIds);
    }

    /**
     * @return array<string, string> the person id of each member of my team, by member id
     */
    private function personIdsOfMyTeam(string $me): array
    {
        $team = new KeptTeam();
        $this->viewMyTeam->__invoke(new ViewMyTeam($me), $team);

        return array_column(array_map(static fn (Teammate $member): array => [$member->memberId, $member->personId], $team->team->members), 1, 0);
    }

    private static function colleague(string $memberId, ?PersonCard $profile): ColleagueResource
    {
        return new ColleagueResource($memberId, new PersonNameResource($profile?->firstName, $profile?->lastName), $profile?->email);
    }
}
