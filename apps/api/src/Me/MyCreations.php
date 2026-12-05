<?php

declare(strict_types=1);

namespace App\Me;

use App\Me\Resource\MyCreationLinksResource;
use App\Security\IntentLinks;
use App\Security\User;
use App\Shared\Links;
use App\Shared\Resource\LinkResource;

/**
 * The creations my account offers me, each under the roles its controller requires (ADR 0250). Their collections offer
 * them too.
 */
final readonly class MyCreations
{
    /** Each creation's link name, with its route and the roles its controller requires. */
    private const array CREATIONS = [
        'startProspecting' => ['api_organizations_start_prospecting', ['ROLE_PROSPECTOR']],
        'collect' => ['api_contacts_collect', ['ROLE_PROSPECTOR', User::PERSONAL_DATA]],
        'prepare' => ['api_campaigns_prepare', ['ROLE_PROSPECTOR', User::PERSONAL_DATA]],
    ];

    public function __construct(private Links $routes, private IntentLinks $intentLinks)
    {
    }

    public function links(): MyCreationLinksResource
    {
        return new MyCreationLinksResource(...$this->offered());
    }

    /**
     * @return array<string, LinkResource> by link name
     */
    private function offered(): array
    {
        $offered = [];

        foreach (self::CREATIONS as $name => [$route, $roles]) {
            if ($this->holdsAll($roles)) {
                $offered[$name] = $this->routes->to($route);
            }
        }

        return $offered;
    }

    /**
     * @param list<string> $roles
     */
    private function holdsAll(array $roles): bool
    {
        return array_all($roles, fn (string $role): bool => $this->intentLinks->holds($role));
    }
}
