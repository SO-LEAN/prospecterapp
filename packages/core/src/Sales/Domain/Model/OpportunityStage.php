<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Domain\Model;

use Prospecter\Core\Sales\Domain\Exception\ClosingIsNotAMove;
use Prospecter\Core\Sales\Domain\Exception\UnknownStage;

/**
 * Where an open opportunity stands, in the order a deal goes through them. Won and lost are not stages: they close it.
 */
enum OpportunityStage: string
{
    case Discovery = 'discovery';
    case Qualification = 'qualification';
    case Proposal = 'proposal';
    case ClientInterviews = 'clientInterviews';
    case Negotiation = 'negotiation';

    private const array CLOSINGS = ['won', 'lost'];

    /**
     * @throws ClosingIsNotAMove
     * @throws UnknownStage
     */
    public static function named(string $name): self
    {
        return match (true) {
            in_array($name, self::CLOSINGS, true) => throw ClosingIsNotAMove::named($name),
            default => self::tryFrom($name) ?? throw UnknownStage::named($name),
        };
    }
}
