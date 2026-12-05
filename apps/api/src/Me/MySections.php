<?php

declare(strict_types=1);

namespace App\Me;

use App\Me\Resource\MySectionLinksResource;
use App\Security\IntentLinks;
use App\Security\User;
use App\Shared\Links;
use App\Shared\Resource\LinkResource;
use App\Shared\Resource\TemplatedLinkResource;

/**
 * The sections my account leads me to, each under the roles its controller requires (ADR 0251). The calendar reads a
 * period that I bring, so its link is a template of its query.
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
    ];

    /** The values the calendar's reader brings: the period, and their time zone. */
    private const array CALENDAR_QUERY = ['from', 'to', 'timeZone'];

    public function __construct(private Links $routes, private IntentLinks $intentLinks)
    {
    }

    public function links(): MySectionLinksResource
    {
        return new MySectionLinksResource(
            dashboard: $this->linkTo('dashboard'),
            organizations: $this->linkTo('organizations'),
            contacts: $this->linkTo('contacts'),
            calendar: $this->calendar(),
            campaigns: $this->linkTo('campaigns'),
            toDos: $this->linkTo('toDos'),
        );
    }

    private function linkTo(string $section): ?LinkResource
    {
        [$route, $roles] = self::SECTIONS[$section];

        return $this->holdsAll($roles) ? $this->routes->to($route) : null;
    }

    private function calendar(): ?TemplatedLinkResource
    {
        [$route, $roles] = self::SECTIONS['calendar'];

        return $this->holdsAll($roles) ? $this->routes->templated($route, ...self::CALENDAR_QUERY) : null;
    }

    /**
     * @param list<string> $roles
     */
    private function holdsAll(array $roles): bool
    {
        return array_all($roles, fn (string $role): bool => $this->intentLinks->holds($role));
    }
}
