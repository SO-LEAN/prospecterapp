<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Application\Contact\ViewContactsIntents;

/**
 * Gets what the reader may do with their account's contacts, for a list that another context arranges.
 */
final readonly class ViewContactsIntents
{
    public function __construct(public string $readerId)
    {
    }
}
