<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Domain\Model;

/**
 * The size is in bytes. An image embedded in the body is not an attachment (ADR 0182).
 */
final readonly class MailboxAttachment
{
    public function __construct(
        public string $providerId,
        public string $name,
        public int $size,
    ) {
    }
}
