<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Domain\Model;

/**
 * What a reader may do with their account's contacts as a whole. A contact collected from the list still names its
 * organizations. Recognizing a caller finds the organizations and the contacts that have the number calling.
 */
enum ContactsIntent
{
    case SearchByText;
    case Collect;
    case RecognizeCaller;
}
