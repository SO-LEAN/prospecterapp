<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Contract\Service\PresentMembers;

interface PresentMembersService
{
    public function __invoke(PresentMembers $query, PresentMembersOutput $output): void;
}
