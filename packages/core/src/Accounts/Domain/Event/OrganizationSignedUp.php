<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Domain\Event;

/**
 * A person signed their organization up alone. The sign-up waits for its email's confirmation.
 */
final readonly class OrganizationSignedUp extends SignUpEvent
{
}
