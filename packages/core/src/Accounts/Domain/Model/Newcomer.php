<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Domain\Model;

use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

final readonly class Newcomer
{
    /**
     * @param list<Role> $roles
     */
    public function __construct(
        public MemberId $id,
        public ProfileId $profile,
        public array $roles,
    ) {
    }
}
