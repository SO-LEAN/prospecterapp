<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Account\DiscardRemovedAccountLogo;

use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;
use Prospecter\Core\SharedKernel\Application\Port\Storage;

/**
 * Removes an account logo's file from the storage, only once the removal is saved. A removal that fails keeps the file.
 * When the command comes again, it removes nothing more.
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
