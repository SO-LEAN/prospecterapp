<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\ViewOrganization;

use Prospecter\Core\Prospecting\Application\Port\OrganizationSheetRetriever;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;

/**
 * The organization's sheet with its follow-up. The client reads its temperature at the query's moment.
 */
final readonly class ViewOrganizationHandler implements QueryHandler
{
    public function __construct(private OrganizationSheetRetriever $organizationSheetRetriever)
    {
    }

    public function __invoke(ViewOrganization $query, ViewOrganizationOutput $output): void
    {
        $output->present($this->organizationSheetRetriever->get(new OrganizationId($query->id)));
    }
}
