<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Domain\Exception;

use Prospecter\Core\SharedKernel\Domain\Exception\BusinessRuleViolation;

/**
 * The mailboxes publish to the topic's full name, with its project (ADR 0154).
 */
final class InvalidTopic extends BusinessRuleViolation
{
    public static function inFull(): self
    {
        return self::because('A topic name must look like projects/<project>/topics/<topic>', 'topic');
    }
}
