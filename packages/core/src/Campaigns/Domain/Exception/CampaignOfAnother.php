<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Domain\Exception;

use Prospecter\Core\SharedKernel\Domain\Exception\NotAllowed;

final class CampaignOfAnother extends NotAllowed
{
    public static function named(string $campaign): self
    {
        return self::because('An AI only runs its member\'s campaigns', context: ['campaign' => $campaign]);
    }
}
