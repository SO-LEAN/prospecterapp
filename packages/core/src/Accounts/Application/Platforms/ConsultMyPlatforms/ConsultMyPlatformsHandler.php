<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Platforms\ConsultMyPlatforms;

use Prospecter\Core\Accounts\Application\Port\MyPlatformsRetriever;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

final readonly class ConsultMyPlatformsHandler implements QueryHandler
{
    public function __construct(private MyPlatformsRetriever $myPlatformsRetriever)
    {
    }

    public function __invoke(ConsultMyPlatforms $query, ConsultMyPlatformsOutput $output): void
    {
        $output->present($this->myPlatformsRetriever->of(new MemberId($query->memberId)));
    }
}
