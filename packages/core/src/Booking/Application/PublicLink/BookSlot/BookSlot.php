<?php

declare(strict_types=1);

namespace Prospecter\Core\Booking\Application\PublicLink\BookSlot;

final readonly class BookSlot
{
    public function __construct(
        public string $code,
        public string $appointmentId,
        public string $bookerId,
        public string $channel,
        public \DateTimeImmutable $slot,
        public string $firstName,
        public string $lastName,
        public string $phone,
        public string $email,
        public ?string $subject,
        public \DateTimeImmutable $executedAt,
        public ?string $language = null,
    ) {
    }
}
