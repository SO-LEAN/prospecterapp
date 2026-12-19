<?php

declare(strict_types=1);

namespace App\Me;

use App\Me\Resource\MySectionLinksResource;
use App\Security\IntentLinks;
use App\Security\User;
use App\Shared\Links;
use App\Shared\Resource\LinkResource;

/**
 * The sections my account leads me to, each under the roles its controller requires (ADR 0251). A link only says that
 * I may reach the section (ADR 0254).
 */
final readonly class MySections
{
    /** Each section's route, with the roles its controller requires. */
    private const array SECTIONS = [
        'dashboard' => ['api_dashboard', ['ROLE_PROSPECTOR']],
        'organizations' => ['api_organizations_search', ['ROLE_PROSPECTOR']],
        'contacts' => ['api_contacts_search', ['ROLE_PROSPECTOR']],
        'calendar' => ['api_me_calendar', ['ROLE_PROSPECTOR']],
        'campaigns' => ['api_campaigns_list', ['ROLE_PROSPECTOR', User::PERSONAL_DATA]],
        'toDos' => ['api_me_to_dos', ['ROLE_PROSPECTOR', User::PERSONAL_DATA]],
        'pipeline' => ['api_pipeline', ['ROLE_PROSPECTOR']],
        'signUps' => ['api_sign_ups_list', [User::SUPER_ADMIN]],
        'members' => ['api_members_find', [User::SUPER_ADMIN]],
        'synchronizeSchoolHolidays' => ['api_school_holidays_synchronize', [User::SUPER_ADMIN]],
    ];

    public function __construct(private Links $routes, private IntentLinks $intentLinks)
    {
    }

    public function links(): MySectionLinksResource
    {
        return new MySectionLinksResource(
            dashboard: $this->linkTo('dashboard'),
            organizations: $this->linkTo('organizations'),
            contacts: $this->linkTo('contacts'),
            calendar: $this->linkTo('calendar'),
            campaigns: $this->linkTo('campaigns'),
            toDos: $this->linkTo('toDos'),
            pipeline: $this->linkTo('pipeline'),
            signUps: $this->linkTo('signUps'),
            members: $this->linkTo('members'),
            synchronizeSchoolHolidays: $this->linkTo('synchronizeSchoolHolidays'),
        );
    }

    private function linkTo(string $section): ?LinkResource
    {
        [$route, $roles] = self::SECTIONS[$section];

        return $this->intentLinks->holdsAll($roles) ? $this->routes->to($route) : null;
    }
}
