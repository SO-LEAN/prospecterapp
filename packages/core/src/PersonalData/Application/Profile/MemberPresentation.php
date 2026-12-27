<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Application\Profile;

use Prospecter\Core\SharedKernel\Application\Response\FileResponse;

final readonly class MemberPresentation
{
    public function __construct(
        public string $personId,
        public ?string $firstName,
        public ?string $lastName,
        public ?FileResponse $picture,
        public string $purpose,
    ) {
    }
}
