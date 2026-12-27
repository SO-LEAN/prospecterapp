<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Contract\Service\ViewMembers;

/** It refuses nothing: an unknown member is absent from its answer (ADR 0045, 0089). */
interface ViewMembersService
{
    public function __invoke(ViewMembers $query, ViewMembersOutput $output): void;
}
