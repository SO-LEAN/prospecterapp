<?php

declare(strict_types=1);

namespace App\Consistency;

enum Correction: string
{
    case RebuildTheFigures = 'app:reporting:rebuild';
    case RebuildTheTags = 'app:tags:rebuild --account=<account>';
    case GiveTheReactionAgain = 'app:integration:redrive, or app:outbox:republish --since=<moment of the gesture> when no failure keeps it';
    case RedriveTheFailures = 'app:integration:redrive';
    case RepublishTheOutbox = 'app:outbox:republish --since=<moment of the first failure>';
    case WriteTheKeysAgain = 'app:keys:rebuild';
    case EraseTheUnattached = 'app:contacts:erase-unattached';
    case PushTheExchangeAgain = 'its holder pushes it again from Prospecter once failed, reconnects, or changes it';
    case MergeOrCorrectByHand = 'the members merge them or correct one of them';
}
