<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Model;

enum OrganizationIntent
{
    case ReviseLegalIdentity;
    case ChangeContactDetails;
    case Relocate;
    case WriteObservations;
    case AttachToHolding;
    case DetachFromHolding;
    case ChangeLogo;
    case RemoveLogo;
    case AddContact;
    case RemoveContact;
    case StopProspecting;
    case DismissPossibleDuplicate;
    case Complete;
    case ReviseFromDirectory;
}
