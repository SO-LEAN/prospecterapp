<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Model;

final readonly class ImportedEmail
{
    public function __construct(
        public string $provider,
        public string $identity,
        public ?string $providerMessageId = null,
    ) {
    }
}
