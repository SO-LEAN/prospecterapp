<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Contract\Service\PresentMembers;

final readonly class PresentMembers
{
    /**
     * @param list<string> $personIds
     */
    public function __construct(public array $personIds)
    {
    }
}
