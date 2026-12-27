<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Domain\Model;

final readonly class RenderedMessage
{
    public function __construct(
        public ?string $subject,
        public string $text,
    ) {
    }
}
