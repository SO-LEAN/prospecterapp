<?php

declare(strict_types=1);

namespace App\Connectors\Input;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class GmailNotificationsInput
{
    public function __construct(
        #[Assert\NotBlank]
        public ?string $topic = null,
        #[Assert\NotBlank]
        #[Assert\Email]
        public ?string $pushAccount = null,
    ) {
    }
}
