<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Domain\Model;

/**
 * What a member can do with an opportunity in its current state.
 */
enum OpportunityIntent
{
    /** Move it forward or back to another stage. */
    case MoveOpportunity;
    /** Close it as won. */
    case WinOpportunity;
    /** Close it as lost, for a reason. */
    case LoseOpportunity;
    /** Correct what it carries, after a typing error. */
    case ReviseOpportunity;
    /** Erase it, after a typing error. */
    case EraseOpportunity;
    /** Add an exchange to its timeline. */
    case LinkExchange;
    /** Take an exchange out of its timeline. */
    case UnlinkExchange;
}
