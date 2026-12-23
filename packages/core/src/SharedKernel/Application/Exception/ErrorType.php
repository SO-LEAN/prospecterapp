<?php

declare(strict_types=1);

namespace Prospecter\Core\SharedKernel\Application\Exception;

enum ErrorType
{
    /** Unknown, or the caller cannot reach it. */
    case NotFound;
    case NotAllowed;
    case NotPossibleInItsState;
    case BusinessRuleViolated;
}
