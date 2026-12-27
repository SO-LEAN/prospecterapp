<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Contact\GetContactsTemperatures;

use Prospecter\Core\Prospecting\Application\Port\ContactsTemperaturesRetriever;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Port\Prospectors;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

final readonly class GetContactsTemperaturesHandler implements QueryHandler
{
    public function __construct(private ContactsTemperaturesRetriever $contactsTemperaturesRetriever, private Prospectors $prospectors)
    {
    }

    public function __invoke(GetContactsTemperatures $query, GetContactsTemperaturesOutput $output): void
    {
        $prospector = $this->prospectors->prospectorFrom(new MemberId($query->prospectorId));
        $contacts = array_map(static fn (string $id): ContactId => new ContactId($id), $query->personIds);

        $output->present($this->contactsTemperaturesRetriever->of($prospector->accountId, $contacts));
    }
}
