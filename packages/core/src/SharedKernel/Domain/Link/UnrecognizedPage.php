<?php

declare(strict_types=1);

namespace Prospecter\Core\SharedKernel\Domain\Link;

use Prospecter\Core\SharedKernel\Domain\Exception\BusinessRuleViolation;

/**
 * A school's page or a showcase page on LinkedIn, a search: it points to no person and no organization.
 */
final class UnrecognizedPage extends BusinessRuleViolation
{
    public static function on(string $host): self
    {
        return self::because(sprintf('Prospecter does not recognize this %s page as a person\'s or an organization\'s page', $host), 'links', context: ['host' => $host]);
    }
}
