<?php

declare(strict_types=1);

namespace Prospecter\Core\SharedKernel\Domain\Link;

enum Designated: string
{
    case Person = 'person';
    case Organization = 'organization';
}
