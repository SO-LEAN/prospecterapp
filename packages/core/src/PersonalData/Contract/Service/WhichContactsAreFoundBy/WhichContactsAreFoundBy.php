<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Contract\Service\WhichContactsAreFoundBy;

final readonly class WhichContactsAreFoundBy
{
    public function __construct(
        public string $readerId,
        public string $search,
    ) {
    }
}
