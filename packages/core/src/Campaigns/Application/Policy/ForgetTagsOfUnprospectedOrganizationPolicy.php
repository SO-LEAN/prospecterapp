<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Application\Policy;

use Prospecter\Core\Campaigns\Application\Tagging\ForgetTagsOfUnprospectedOrganization\ForgetTagsOfUnprospectedOrganization;
use Prospecter\Core\Prospecting\Contract\Event\OrganizationFactsChanged;
use Prospecter\Core\SharedKernel\Application\Handler\Policy;

final readonly class ForgetTagsOfUnprospectedOrganizationPolicy implements Policy
{
    public function __invoke(OrganizationFactsChanged $event): ?ForgetTagsOfUnprospectedOrganization
    {
        return $event->present ? null : new ForgetTagsOfUnprospectedOrganization($event->accountId, $event->organizationId, $event->occurredAt);
    }
}
