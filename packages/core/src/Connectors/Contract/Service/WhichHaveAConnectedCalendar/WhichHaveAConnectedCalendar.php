<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Contract\Service\WhichHaveAConnectedCalendar;

/**
 * The question is about a set of members: a single member is a set of one (ADR 0089).
 */
final readonly class WhichHaveAConnectedCalendar
{
    /**
     * @param list<string> $memberIds
     */
    public function __construct(public array $memberIds)
    {
    }
}
