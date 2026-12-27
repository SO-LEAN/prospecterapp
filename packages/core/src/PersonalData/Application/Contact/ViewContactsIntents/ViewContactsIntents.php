<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Application\Contact\ViewContactsIntents;

final readonly class ViewContactsIntents
{
    public function __construct(public string $readerId)
    {
    }
}
