<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\DiscardRemovedLogo;

use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;
use Prospecter\Core\SharedKernel\Application\Port\Storage;

/**
 * The logo's file goes once the removal is written, never before, so a gesture that fails keeps its logo whole.
 */
final readonly class DiscardRemovedLogoHandler implements CommandHandler
{
    public function __construct(private Storage $storage)
    {
    }

    public function __invoke(DiscardRemovedLogo $command): void
    {
        $this->storage->remove($command->logo);
    }
}
