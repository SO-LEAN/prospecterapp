<?php

declare(strict_types=1);

namespace Prospecter\Core\Accounts\Application\Member\ChangeMyLanguage;

final readonly class ChangeMyLanguage
{
    public function __construct(
        public string $memberId,
        public string $language,
        public \DateTimeImmutable $executedAt,
    ) {
    }
}
