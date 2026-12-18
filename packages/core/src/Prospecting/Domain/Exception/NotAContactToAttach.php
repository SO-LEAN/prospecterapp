<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Exception;

use Prospecter\Core\SharedKernel\Domain\Exception\NotPossibleInItsState;

/**
 * Only a contact to attach has a holder (ADR 0146). Once attached, a contact belongs to the whole account, so nobody
 * transfers them.
 */
final class NotAContactToAttach extends NotPossibleInItsState
{
}
