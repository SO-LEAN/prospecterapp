<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Attachment;

use Prospecter\Core\Prospecting\Domain\Exception\UnknownAttachment;
use Prospecter\Core\Prospecting\Domain\Model\AttachmentId;
use Prospecter\Core\Prospecting\Domain\Model\Prospector;
use Prospecter\Core\SharedKernel\Domain\Exception\PersonalDataManagersOnly;

final readonly class ExchangeAttachments
{
    /**
     * @param list<AttachmentFile> $attachments
     */
    public function __construct(public array $attachments)
    {
    }

    /**
     * @throws PersonalDataManagersOnly|UnknownAttachment
     */
    #[\NoDiscard]
    public function readBy(Prospector $reader, AttachmentId $id): AttachmentFile
    {
        $reader->ensureMayExchangeWithTheContacts();

        return array_find($this->attachments, static fn (AttachmentFile $attachment): bool => $attachment->id === $id->value) ?? throw UnknownAttachment::identifiedBy($id);
    }
}
