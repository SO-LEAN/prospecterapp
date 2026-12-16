<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Model;

/**
 * Where an opportunity that Sales reports stands, as an organization's follow-up counts it.
 */
enum OpportunityState: string
{
    case Open = 'open';
    case Won = 'won';
    case Lost = 'lost';
    case Erased = 'erased';
}
