<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Application\Person\DiscardRemovedPicture;

use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;
use Prospecter\Core\SharedKernel\Application\Port\Storage;

/**
 * Removes a picture's file from the storage once the removal is written, never before. So a gesture that fails keeps
 * its picture whole. When the command comes again, it removes nothing more.
 */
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
