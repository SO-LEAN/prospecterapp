<?php

declare(strict_types=1);

namespace Prospecter\Core\Sales\Domain\Model;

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
}
