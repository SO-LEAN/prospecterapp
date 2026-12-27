<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Policy;

use Prospecter\Core\Accounts\Application\Member\RegisterTheAttachedMember\RegisterTheAttachedMember;
use Prospecter\Core\Accounts\Domain\Event\SignUpAttached;
use Prospecter\Core\SharedKernel\Application\Handler\Policy;

final readonly class RegisterTheAttachedMemberPolicy implements Policy
{
    public function __invoke(SignUpAttached $event): RegisterTheAttachedMember
    {
        return new RegisterTheAttachedMember(
            memberId: $event->signUpId->value,
            accountId: $event->accountId->value,
            profileId: $event->memberProfile->value,
            roles: $event->roles,
            executedAt: $event->occurredAt,
        );
    }
}
