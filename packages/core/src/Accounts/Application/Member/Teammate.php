<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Member;

final readonly class Teammate
{
    /**
     * @param list<string> $roles their roles' values: ROLE_USER, ROLE_PROSPECTOR...
     */
    public function __construct(
        public string $memberId,
        public string $personId,
        public array $roles,
        public bool $secondFactorIsOn,
    ) {
    }
}
