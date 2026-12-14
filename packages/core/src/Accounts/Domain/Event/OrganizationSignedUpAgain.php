<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Domain\Event;

/**
 * A person whose sign-up was refused signed their organization up again. The sign-up waits for its email's
 * confirmation once more.
 */
final readonly class OrganizationSignedUpAgain extends SignUpEvent
{
}
