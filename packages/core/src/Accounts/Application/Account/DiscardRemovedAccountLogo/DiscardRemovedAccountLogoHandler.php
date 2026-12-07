<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Account\DiscardRemovedAccountLogo;

use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;
use Prospecter\Core\SharedKernel\Application\Port\Storage;

/**
 * Removes the file of an account's logo from the storage once the removal is written, never before. So a gesture that
 * fails keeps its logo whole. When the command comes again, it removes nothing more.
 */
final readonly class DiscardRemovedAccountLogoHandler implements CommandHandler
{
    public function __construct(private Storage $storage)
    {
    }

    public function __invoke(DiscardRemovedAccountLogo $command): void
    {
        $this->storage->remove($command->logo);
    }
}
