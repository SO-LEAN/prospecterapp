<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Domain\Model;

enum ContactsIntent
{
    case SearchByText;
    case Collect;
    case RecognizeCaller;
}
