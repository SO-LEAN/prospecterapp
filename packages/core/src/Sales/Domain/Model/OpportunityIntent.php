<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Domain\Model;

enum OpportunityIntent
{
    case MoveOpportunity;
    case WinOpportunity;
    case LoseOpportunity;
    case ReviseOpportunity;
    case EraseOpportunity;
    case LinkExchange;
    case UnlinkExchange;
}
