<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Application\Client\ViewMyAccountClients;

use Prospecter\Core\Connectors\Application\Port\AccountClientsRetriever;
use Prospecter\Core\Connectors\Domain\Service\Members;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * The clients of the account that the member administers, without their secrets.
 */
final readonly class ViewMyAccountClientsHandler implements QueryHandler
{
    public function __construct(
        private AccountClientsRetriever $accountClientsRetriever,
        private Members $members,
    ) {
    }

    public function __invoke(ViewMyAccountClients $query, ViewMyAccountClientsOutput $output): void
    {
        $output->present($this->accountClientsRetriever->of($this->members->get(new MemberId($query->memberId))->administeredAccount()));
    }
}
