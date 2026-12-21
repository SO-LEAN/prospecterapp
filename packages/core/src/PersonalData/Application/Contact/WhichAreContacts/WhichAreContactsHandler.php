<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Application\Contact\WhichAreContacts;

use Prospecter\Core\PersonalData\Application\Port\PersonPurposeRetriever;
use Prospecter\Core\PersonalData\Contract\Service\WhichAreContacts\WhichAreContacts;
use Prospecter\Core\PersonalData\Contract\Service\WhichAreContacts\WhichAreContactsOutput;
use Prospecter\Core\PersonalData\Contract\Service\WhichAreContacts\WhichAreContactsService;
use Prospecter\Core\PersonalData\Domain\Model\PersonId;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

final readonly class WhichAreContactsHandler implements QueryHandler, WhichAreContactsService
{
    public function __construct(private PersonPurposeRetriever $persons)
    {
    }

    public function __invoke(WhichAreContacts $query, WhichAreContactsOutput $output): void
    {
        $persons = $this->persons->ofIds(array_map(static fn (string $id): PersonId => new PersonId($id), $query->personIds));

        $output->present($persons->contactsOf(new AccountId($query->accountId)));
    }
}
