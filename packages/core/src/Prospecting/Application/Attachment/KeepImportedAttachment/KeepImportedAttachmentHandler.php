<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Attachment\KeepImportedAttachment;

use Prospecter\Core\Prospecting\Application\Port\PrivateStorage;
use Prospecter\Core\Prospecting\Domain\Exception\UnknownUpload;
use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;

final readonly class KeepImportedAttachmentHandler implements CommandHandler
{
    public function __construct(private PrivateStorage $privateStorage)
    {
    }

    /**
     * A command that comes again finds its upload already kept.
     */
    public function __invoke(KeepImportedAttachment $command): void
    {
        try {
            $this->privateStorage->keep($command->upload);
        } catch (UnknownUpload) {
            return;
        }
    }
}
