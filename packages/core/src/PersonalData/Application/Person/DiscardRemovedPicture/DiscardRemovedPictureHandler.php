<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Application\Person\DiscardRemovedPicture;

use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;
use Prospecter\Core\SharedKernel\Application\Port\Storage;

/** A gesture that fails keeps its picture whole: the file goes only once the removal is written (ADR 0101). */
final readonly class DiscardRemovedPictureHandler implements CommandHandler
{
    public function __construct(private Storage $storage)
    {
    }

    public function __invoke(DiscardRemovedPicture $command): void
    {
        $this->storage->remove($command->picture);
    }
}
