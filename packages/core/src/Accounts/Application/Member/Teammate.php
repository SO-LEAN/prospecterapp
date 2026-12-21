<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Member;

/**
 * A member of my account, as my team shows them: their ids, their roles and whether they turned a second factor on.
 * Their name and e-mail are in their profile,
 * which PersonalData keeps under their person id.
 */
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
