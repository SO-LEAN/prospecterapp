<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\ConsultOrganization;

use Prospecter\Core\Prospecting\Application\OrganizationSheet;
use Prospecter\Core\Prospecting\Application\Port\OrganizationSheetRetriever;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Repository\FollowUpRepository;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * Reads the organization's sheet, then its follow-up for its prospecting status.
 */
final readonly class ConsultOrganizationHandler implements QueryHandler
{
    public function __construct(private OrganizationSheetRetriever $organizationSheetRetriever, private FollowUpRepository $followUps)
    {
    }

    public function __invoke(ConsultOrganization $query, ConsultOrganizationOutput $output): void
    {
        $organization = new OrganizationId($query->id);

        $output->present($this->withItsStatus($this->organizationSheetRetriever->get($organization), $organization));
    }

    private function withItsStatus(OrganizationSheet $sheet, OrganizationId $organization): OrganizationSheet
    {
        $followUp = $this->followUps->ofOrganizations(new AccountId($sheet->accountId), [$organization])[0] ?? null;

        return null === $followUp ? $sheet : $sheet->withProspectingStatus($followUp->prospectingStatus()->value);
    }
}
