<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Attachment\DiscardAttachmentsOfErasedExchange;

use Prospecter\Core\Prospecting\Application\Port\PrivateStorage;
use Prospecter\Core\SharedKernel\Application\Handler\CommandHandler;

/**
 * An erased exchange's files may hold personal data (ADR 0077).
 */
final readonly class DiscardAttachmentsOfErasedExchangeHandler implements CommandHandler
{
    public function __construct(private PrivateStorage $privateStorage)
    {
    }

    public function __invoke(DiscardAttachmentsOfErasedExchange $command): void
    {
        foreach ($command->files as $file) {
            $this->privateStorage->remove($file);
        }
    }
}
