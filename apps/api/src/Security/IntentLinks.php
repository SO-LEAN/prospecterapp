<?php

declare(strict_types=1);

namespace App\Security;

use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

/**
 * A resource shows an intent's link only when the core offers the intent and the member holds its controller's role,
 * so a shown link is an accepted call (ADR 0027, 0081).
 */
final readonly class IntentLinks
{
    public function __construct(private AuthorizationCheckerInterface $access)
    {
    }

    /**
     * @param list<string> $offered the names of the intents that the resource's state offers now
     * @param ?string      $role    the role that the intent's controller requires besides reaching the resource
     */
    public function shows(string $intent, array $offered, ?string $role = null): bool
    {
        return in_array($intent, $offered, true) && $this->holds($role);
    }

    public function holds(?string $role): bool
    {
        return null === $role || $this->access->isGranted($role);
    }

    /**
     * @param list<string> $roles the roles that a controller requires together
     */
    public function holdsAll(array $roles): bool
    {
        return array_all($roles, $this->holds(...));
    }
}
