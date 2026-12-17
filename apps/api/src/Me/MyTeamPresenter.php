<?php

declare(strict_types=1);

namespace App\Me;

use App\Me\Resource\MyTeamLinksResource;
use App\Me\Resource\TeammateLinksResource;
use App\Shared\Links;
use App\Shared\Resource\LinkResource;
use Prospecter\Core\Accounts\Application\Member\ConsultMyTeam\ConsultMyTeamOutput;
use Prospecter\Core\Accounts\Application\Member\MyTeam;
use Prospecter\Core\Accounts\Application\Member\Teammate;

/**
 * Presents what Accounts shows of my team: its members, and a link per intent it offers me on it. One presenter serves
 * one call (ADR 0085).
 */
final class MyTeamPresenter implements ConsultMyTeamOutput
{
    private const string CHANGE_ROLES = 'ChangeAMembersRoles';

    private const array ROUTES = [
        'RegisterAMember' => ['registerMember', 'api_me_team_register_member'],
    ];

    public private(set) MyTeam $team;

    public private(set) MyTeamLinksResource $links;

    /** @var array<string, TeammateLinksResource> by member id */
    public private(set) array $teammateLinks;

    public function __construct(private readonly Links $routes)
    {
    }

    public function present(MyTeam $team): void
    {
        $this->team = $team;
        $this->links = new MyTeamLinksResource(...$this->possible($team->teamIntents));
        $this->teammateLinks = array_combine(
            array_map(static fn (Teammate $member): string => $member->memberId, $team->members),
            array_map($this->linksOn(...), $team->members),
        );
    }

    private function linksOn(Teammate $member): TeammateLinksResource
    {
        return in_array(self::CHANGE_ROLES, $member->intents, true)
            ? new TeammateLinksResource($this->routes->to('api_me_team_change_member_roles', ['member' => $member->memberId]))
            : new TeammateLinksResource();
    }

    /**
     * @param list<string> $intents
     *
     * @return array<string, LinkResource> by link name
     */
    private function possible(array $intents): array
    {
        $possible = [];

        foreach ($intents as $intent) {
            if (isset(self::ROUTES[$intent])) {
                [$name, $route] = self::ROUTES[$intent];
                $possible[$name] = $this->routes->to($route);
            }
        }

        return $possible;
    }
}
