<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Model;

use Prospecter\Core\SharedKernel\Domain\Identity\Uuid;

final readonly class AttachmentId extends Uuid
{
    /** A retried delivery of the e-mail finds the same attachments (ADR 0182). */
    public static function ofImportedEmail(ExchangeId $exchange, string $upload): self
    {
        return self::namedBy(sprintf('%s#%s', $exchange->value, $upload));
    }
}
