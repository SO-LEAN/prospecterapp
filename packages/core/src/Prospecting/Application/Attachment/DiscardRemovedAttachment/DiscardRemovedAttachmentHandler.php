<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Attachment\DiscardRemovedAttachment;

use Prospecter\Core\Prospecting\Application\Port\PrivateStorage;
use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;

final readonly class DiscardRemovedAttachmentHandler implements CommandHandler
{
    public function __construct(private PrivateStorage $privateStorage)
    {
    }

    public function __invoke(DiscardRemovedAttachment $command): void
    {
        $this->privateStorage->remove($command->file);
    }
}
