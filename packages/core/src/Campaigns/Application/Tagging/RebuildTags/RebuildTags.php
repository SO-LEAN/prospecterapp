<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Tagging\RebuildTags;

final readonly class RebuildTags
{
    /**
     * @param string|null $accountId the account to rebuild, or null for every account
     */
    public function __construct(public ?string $accountId)
    {
    }
}
