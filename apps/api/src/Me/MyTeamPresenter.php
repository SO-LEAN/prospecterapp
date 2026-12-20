<?php

declare(strict_types=1);

namespace App\Me;

use App\Me\Resource\MyTeamLinksResource;
use App\Me\Resource\TeammateLinksResource;
use App\Shared\Links;
use App\Shared\Resource\LinkResource;
use Prospecter\Core\Accounts\Application\Member\MyTeam;
use Prospecter\Core\Accounts\Application\Member\Teammate;
use Prospecter\Core\Accounts\Application\Member\ViewMyTeam\ViewMyTeamOutput;

/**
 * Presents what Accounts shows of my team: its members, and a link per intent it offers me on it. One presenter serves
 * one call (ADR 0085).
 */
final class MyTeamPresenter implements ViewMyTeamOutput
{
    private const string CHANGE_ROLES = 'ChangeAMembersRoles';

    private const string REMOVE = 'RemoveAMember';

    private const string RESET_SECOND_FACTOR = 'ResetASecondFactor';

    private const array ROUTES = [
        'RegisterAMember' => ['registerMember', 'api_me_team_register_member'],
    ];

    public private(set) MyTeam $team;

    public private(set) MyTeamLinksResource $links;

    /** @var array<string, TeammateLinksResource> by member id */
    public private(set) array $teammateLinks;

    public function __construct(private readonly Links $routes, private readonly string $reader)
    {
    }

    public function present(MyTeam $team): void
    {
        $this->team = $team;
        $this->links = new MyTeamLinksResource(...$this->possible($team->teamIntentsOf($this->reader)));
        $this->teammateLinks = array_combine(
            array_map(static fn (Teammate $member): string => $member->memberId, $team->members),
            array_map($this->linksOn(...), $team->members),
        );
    }

    private function linksOn(Teammate $member): TeammateLinksResource
    {
        $intents = $this->team->intentsOn($member, $this->reader);
        $removable = in_array(self::REMOVE, $intents, true);

        return new TeammateLinksResource(
            changeRoles: in_array(self::CHANGE_ROLES, $intents, true) ? $this->routes->to('api_me_team_change_member_roles', ['member' => $member->memberId]) : null,
            remove: $removable ? $this->routes->to('api_me_team_remove_member', ['member' => $member->memberId]) : null,
            removal: $removable ? $this->routes->to('api_me_team_member_removal', ['member' => $member->memberId]) : null,
            resetSecondFactor: in_array(self::RESET_SECOND_FACTOR, $intents, true) ? $this->routes->to('api_me_team_reset_second_factor', ['member' => $member->memberId]) : null,
        );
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
