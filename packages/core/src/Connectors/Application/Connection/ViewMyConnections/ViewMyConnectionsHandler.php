<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Application\Connection\ViewMyConnections;

use Prospecter\Core\Connectors\Application\Port\MyConnectionsRetriever;
use Prospecter\Core\Connectors\Domain\Service\Members;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

final readonly class ViewMyConnectionsHandler implements QueryHandler
{
    public function __construct(
        private MyConnectionsRetriever $myConnectionsRetriever,
        private Members $members,
    ) {
    }

    public function __invoke(ViewMyConnections $query, ViewMyConnectionsOutput $output): void
    {
        $me = new MemberId($query->memberId);

        $output->present($this->myConnectionsRetriever->mine($me, $this->members->get($me)->accountId, $query->readAt));
    }
}
