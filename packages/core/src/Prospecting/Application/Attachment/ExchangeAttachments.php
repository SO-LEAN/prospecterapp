<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Attachment;

use Prospecter\Core\Prospecting\Domain\Exception\UnknownAttachment;
use Prospecter\Core\Prospecting\Domain\Model\AttachmentId;
use Prospecter\Core\Prospecting\Domain\Model\Prospector;
use Prospecter\Core\SharedKernel\Domain\Exception\PersonalDataManagersOnly;

/**
 * The files attached to an exchange. A prospector without the right to manage personal data reads none of them
 * (ADR 0078): the read model asks the prospector, as the exchange does.
 */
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
