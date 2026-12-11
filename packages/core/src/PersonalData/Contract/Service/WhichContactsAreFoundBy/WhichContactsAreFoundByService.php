<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Contract\Service\WhichContactsAreFoundBy;

/**
 * The service PersonalData offers the other contexts (ADR 0045, 0089). It refuses nothing. What the member may not find
 * is absent.
 */
interface WhichContactsAreFoundByService
{
    public function __invoke(WhichContactsAreFoundBy $query, WhichContactsAreFoundByOutput $output): void;
}
