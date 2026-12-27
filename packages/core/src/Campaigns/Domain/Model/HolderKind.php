<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Domain\Model;

enum HolderKind: string
{
    case Organization = 'organization';
    case Contact = 'contact';
}
