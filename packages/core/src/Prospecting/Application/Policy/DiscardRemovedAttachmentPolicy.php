<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Policy;

use Prospecter\Core\Prospecting\Application\Attachment\DiscardRemovedAttachment\DiscardRemovedAttachment;
use Prospecter\Core\Prospecting\Domain\Event\AttachmentRemoved;
use Prospecter\Core\SharedKernel\Application\Handler\Policy;

final readonly class DiscardRemovedAttachmentPolicy implements Policy
{
    public function __invoke(AttachmentRemoved $event): DiscardRemovedAttachment
    {
        return new DiscardRemovedAttachment($event->file, $event->occurredAt);
    }
}
