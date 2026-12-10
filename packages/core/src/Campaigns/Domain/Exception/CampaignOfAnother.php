<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Domain\Exception;

use Prospecter\Core\SharedKernel\Domain\Exception\NotAllowed;

/**
 * An AI runs only the campaigns its member prepared. So each recipient it gets is one its member can handle.
 */
final class CampaignOfAnother extends NotAllowed
{
    public static function named(string $campaign): self
    {
        return self::because('An AI only runs its member\'s campaigns', context: ['campaign' => $campaign]);
    }
}
