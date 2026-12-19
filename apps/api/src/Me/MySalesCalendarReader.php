<?php

declare(strict_types=1);

namespace App\Me;

use App\Me\Resource\SalesCalendarResource;
use App\Shared\Links;
use Prospecter\Core\Accounts\Application\SalesCalendar\ViewMySalesCalendar\ViewMySalesCalendar;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Reads my account's sales calendar as the API shows it, for the endpoint and its tool.
 */
final readonly class MySalesCalendarReader
{
    public function __construct(
        #[Target]
        private QueryHandler $viewMySalesCalendar,
        private Links $links,
    ) {
    }

    public function read(string $me, int $year, ?int $month): SalesCalendarResource
    {
        $presenter = new SalesCalendarResourcePresenter($this->links, $year, $month);
        $this->viewMySalesCalendar->__invoke(new ViewMySalesCalendar($me, $year, $month), $presenter);

        return $presenter->resource;
    }
}
