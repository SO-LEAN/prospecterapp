<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Application\Policy;

use Prospecter\Core\PersonalData\Application\Person\DiscardRemovedPicture\DiscardRemovedPicture;
use Prospecter\Core\PersonalData\Domain\Event\PersonPictureRemoved;
use Prospecter\Core\SharedKernel\Application\Handler\Policy;

final readonly class DiscardRemovedPicturePolicy implements Policy
{
    public function __invoke(PersonPictureRemoved $event): DiscardRemovedPicture
    {
        return new DiscardRemovedPicture($event->picture, $event->occurredAt);
    }
}
