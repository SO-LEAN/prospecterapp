<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\FindEstablishments;

use Prospecter\Core\Prospecting\Application\Organization\SearchEstablishments\FoundEstablishment;
use Prospecter\Core\Prospecting\Domain\Port\EstablishmentDirectory;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;

final readonly class FindEstablishmentsHandler implements QueryHandler
{
    public function __construct(
        private EstablishmentDirectory $directory,
    ) {
    }

    public function __invoke(FindEstablishments $query, FindEstablishmentsOutput $output): void
    {
        $output->present(array_map(FoundEstablishment::of(...), $this->directory->named($query->name)));
    }
}
