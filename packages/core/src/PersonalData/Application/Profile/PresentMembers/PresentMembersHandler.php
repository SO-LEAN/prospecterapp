<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Application\Profile\PresentMembers;

use Prospecter\Core\PersonalData\Application\Port\MemberPresentationRetriever;
use Prospecter\Core\PersonalData\Contract\Service\PresentMembers\PresentMembers;
use Prospecter\Core\PersonalData\Contract\Service\PresentMembers\PresentMembersOutput;
use Prospecter\Core\PersonalData\Contract\Service\PresentMembers\PresentMembersService;
use Prospecter\Core\PersonalData\Domain\Model\PersonId;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;

final readonly class PresentMembersHandler implements QueryHandler, PresentMembersService
{
    public function __construct(private MemberPresentationRetriever $memberPresentationRetriever)
    {
    }

    public function __invoke(PresentMembers $query, PresentMembersOutput $output): void
    {
        $output->present($this->memberPresentationRetriever->ofIds(array_map(static fn (string $id): PersonId => new PersonId($id), $query->personIds))->presented());
    }
}
