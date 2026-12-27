<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Model;

enum TimelineIntent
{
    case ViewTimeline;
    case LogExchange;
    case PlanExchange;
}
