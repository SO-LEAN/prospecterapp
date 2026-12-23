<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Domain\Rule;

use Prospecter\Core\PersonalData\Domain\Model\Purpose;

final readonly class MemberPresentation
{
    #[\NoDiscard]
    public static function presents(Purpose $purpose): bool
    {
        return Purpose::Membership === $purpose;
    }
}
