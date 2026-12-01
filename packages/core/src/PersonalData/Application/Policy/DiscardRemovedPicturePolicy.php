<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Application\Policy;

use Prospecter\Core\PersonalData\Application\Person\DiscardRemovedPicture\DiscardRemovedPicture;
use Prospecter\Core\PersonalData\Domain\Event\PersonPictureRemoved;
use Prospecter\Core\SharedKernel\Application\Handler\Policy;

/**
 * When a person's picture is removed, its file leaves the storage, once the removal is written (ADR 0101).
 */
final readonly class DiscardRemovedPicturePolicy implements Policy
{
    public function __invoke(PersonPictureRemoved $event): DiscardRemovedPicture
    {
        return new DiscardRemovedPicture($event->picture, $event->occurredAt);
    }
}
