<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Identification\RecognizeCallingOrganization;

final readonly class RecognizeCallingOrganization
{
    public function __construct(
        public string $prospectorId,
        public string $phoneNumber,
    ) {
    }
}
