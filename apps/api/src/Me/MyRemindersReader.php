<?php

declare(strict_types=1);

namespace App\Me;

use App\Me\Resource\RemindersResource;
use App\Shared\Links;
use Prospecter\Core\Accounts\Application\Reminders\ViewMyReminders\ViewMyReminders;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Symfony\Component\DependencyInjection\Attribute\Target;

final readonly class MyRemindersReader
{
    public function __construct(
        #[Target]
        private QueryHandler $viewMyReminders,
        private Links $links,
    ) {
    }

    public function read(string $me): RemindersResource
    {
        $presenter = new RemindersResourcePresenter($this->links);
        $this->viewMyReminders->__invoke(new ViewMyReminders($me), $presenter);

        return $presenter->resource;
    }
}
