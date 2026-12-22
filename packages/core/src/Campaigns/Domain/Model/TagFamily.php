<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Domain\Model;

enum TagFamily: string
{
    case OrganizationType = 'organizationType';
    case Relationship = 'relationship';
    case Technology = 'technology';
}
