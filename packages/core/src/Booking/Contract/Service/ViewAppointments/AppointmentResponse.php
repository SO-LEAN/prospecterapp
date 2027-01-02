<?php

declare(strict_types=1);

namespace Prospecter\Core\Booking\Contract\Service\ViewAppointments;

/**
 * The start is on the host's clock, the channel `call` or `videoCall`, the phone E.164 and the e-mail lower case.
 * `language` is the code of the language the booker booked in, null when they gave none.
 */
final readonly class AppointmentResponse
{
    public function __construct(
        public string $appointmentId,
        public string $hostId,
        public \DateTimeImmutable $startsAt,
        public int $durationInMinutes,
        public string $channel,
        public string $firstName,
        public string $lastName,
        public string $phone,
        public string $email,
        public ?string $subject,
        public ?string $language,
    ) {
    }
}
