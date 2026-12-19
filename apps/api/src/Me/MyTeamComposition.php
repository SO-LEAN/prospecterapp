<?php

declare(strict_types=1);

namespace App\Me;

use App\Me\Resource\TeamLinksResource;
use App\Me\Resource\TeammateLinksResource;
use App\Me\Resource\TeammateResource;
use App\Me\Resource\TeamResource;
use App\PersonalData\Resource\PersonNameResource;
use App\Shared\ImageResourceFactory;
use App\Shared\Links;
use Prospecter\Core\Accounts\Application\Member\ConsultMyTeam\ConsultMyTeam;
use Prospecter\Core\Accounts\Application\Member\Teammate;
use Prospecter\Core\PersonalData\Application\Person\ConsultPersons\ConsultPersons;
use Prospecter\Core\PersonalData\Application\Person\ConsultPersons\KeptPersons;
use Prospecter\Core\PersonalData\Application\PersonCard;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Composes my team (ADR 0217). Accounts reads the members of my account, their roles and what I may do on my team
 * (`MyTeamPresenter`). PersonalData reads their profiles, as I may read them, in one call. The parts are joined by the
 * persons' ids.
 */
final readonly class MyTeamComposition
{
    public function __construct(
        #[Target]
        private QueryHandler $consultMyTeam,
        #[Target]
        private QueryHandler $consultPersons,
        private ImageResourceFactory $images,
        private Links $links,
    ) {
    }

    public function read(string $me): TeamResource
    {
        $team = new MyTeamPresenter($this->links);
        $this->consultMyTeam->__invoke(new ConsultMyTeam($me), $team);
        $profiles = $this->profilesOf($me, $team->team->members);

        return new TeamResource(
            array_map(fn (Teammate $member): TeammateResource => $this->teammateOf($member, $member->memberId === $me, $profiles[$member->personId] ?? null, $team->teammateLinks[$member->memberId]), $team->team->members),
            new TeamLinksResource($this->links->to('api_me_team'), $team->links->registerMember),
        );
    }

    /**
     * @param list<Teammate> $members
     *
     * @return array<string, PersonCard> by person id, the profiles PersonalData gives back
     */
    private function profilesOf(string $me, array $members): array
    {
        $kept = new KeptPersons();
        $this->consultPersons->__invoke(new ConsultPersons($me, array_map(static fn (Teammate $member): string => $member->personId, $members)), $kept);

        return $kept->persons;
    }

    private function teammateOf(Teammate $member, bool $isMe, ?PersonCard $profile, TeammateLinksResource $links): TeammateResource
    {
        return new TeammateResource(
            $member->memberId,
            $isMe,
            new PersonNameResource($profile?->firstName, $profile?->lastName),
            $profile?->email,
            $this->images->create($profile?->picture?->url),
            TeamRoles::namesOf($member->roles),
            $links,
        );
    }
}
