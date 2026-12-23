<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Exception;

use Prospecter\Core\SharedKernel\Domain\Exception\NotAllowed;

final class ContactToAttachOfAnother extends NotAllowed
{
    public static function untilAttached(): self
    {
        return self::because('Until a contact is attached, only the member who met them can deal with them');
    }
}
