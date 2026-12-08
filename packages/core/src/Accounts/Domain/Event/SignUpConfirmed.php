<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Domain\Event;

/**
 * The person who signed up confirmed their email. The sign-up waits for its validation.
 */
final readonly class SignUpConfirmed extends SignUpEvent
{
}
