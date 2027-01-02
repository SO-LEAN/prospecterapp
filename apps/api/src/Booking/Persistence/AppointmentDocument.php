<?php

declare(strict_types=1);

namespace App\Booking\Persistence;

use App\Shared\Persistence\Documents;
use App\Shared\Persistence\Hydrator;
use App\Shared\Typed;
use Prospecter\Core\Booking\Contract\Service\ViewAppointments\AppointmentResponse;
use Prospecter\Core\Booking\Domain\Model\Appointment;
use Prospecter\Core\Booking\Domain\Model\AppointmentId;
use Prospecter\Core\Booking\Domain\Model\Booker;
use Prospecter\Core\Booking\Domain\Model\BookerId;
use Prospecter\Core\Booking\Domain\Model\Channel;
use Prospecter\Core\Booking\Domain\Model\SlotDuration;
use Prospecter\Core\SharedKernel\Domain\Contact\Email;
use Prospecter\Core\SharedKernel\Domain\Contact\PhoneNumber;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Prospecter\Core\SharedKernel\Domain\Language\Language;

final class AppointmentDocument
{
    /**
     * @return array<string, mixed>
     */
    public static function of(Appointment $appointment): array
    {
        $state = Hydrator::stateOf($appointment);
        $booker = $appointment->booker();

        return [
            'id' => $appointment->id()->value,
            'accountId' => $appointment->accountId()->value,
            'host' => $appointment->host()->value,
            'bookerId' => $appointment->bookerId()->value,
            'slot' => Documents::moment($appointment->slot()),
            'timeZone' => $appointment->slot()->getTimezone()->getName(),
            'minutes' => $appointment->minutes(),
            'channel' => $appointment->channel()->value,
            'firstName' => $booker->firstName,
            'lastName' => $booker->lastName,
            'phone' => $booker->phone->value,
            'email' => $booker->email->value,
            'subject' => $appointment->subject(),
            'language' => Typed::objectOrNull($state['language'], Language::class)?->code(),
            'createdAt' => Documents::moment(Typed::object($state['createdAt'], \DateTimeImmutable::class)),
        ];
    }

    public static function appointment(mixed $document): Appointment
    {
        $document = Typed::document($document);

        return Hydrator::restore(Appointment::class, [
            'id' => new AppointmentId(Typed::string($document['id'])),
            'accountId' => new AccountId(Typed::string($document['accountId'])),
            'host' => new MemberId(Typed::string($document['host'])),
            'bookerId' => new BookerId(Typed::string($document['bookerId'])),
            'slot' => self::slotOf($document),
            'duration' => self::durationOf($document),
            'channel' => Channel::from(Typed::string($document['channel'])),
            'booker' => Hydrator::restore(Booker::class, [
                'firstName' => Typed::string($document['firstName']),
                'lastName' => Typed::string($document['lastName']),
                'phone' => PhoneNumber::of(Typed::string($document['phone'])),
                'email' => new Email(Typed::string($document['email'])),
            ]),
            'subject' => Typed::stringOrNull($document['subject']),
            'createdAt' => Documents::momentOf(Typed::string($document['createdAt'])),
            'language' => self::languageOf($document),
        ]);
    }

    public static function response(mixed $document): AppointmentResponse
    {
        $document = Typed::document($document);

        return new AppointmentResponse(
            Typed::string($document['id']),
            Typed::string($document['host']),
            self::slotOf($document),
            self::durationOf($document)->value,
            Typed::string($document['channel']),
            Typed::string($document['firstName']),
            Typed::string($document['lastName']),
            Typed::string($document['phone']),
            Typed::string($document['email']),
            Typed::stringOrNull($document['subject']),
            self::languageOf($document)?->code(),
        );
    }

    /**
     * An item written before the appointments kept their language has none.
     *
     * @param array<string, mixed> $document
     */
    private static function languageOf(array $document): ?Language
    {
        $code = Typed::stringOrNull($document['language'] ?? null);

        return null === $code ? null : Language::ofCode($code);
    }

    /**
     * @param array<string, mixed> $document
     */
    private static function slotOf(array $document): \DateTimeImmutable
    {
        return Documents::momentOf(Typed::string($document['slot']))->setTimezone(new \DateTimeZone(Typed::string($document['timeZone'])));
    }

    /**
     * An item written before the appointments stored their minutes reads as 15 minutes, the only duration then.
     *
     * @param array<string, mixed> $document
     */
    private static function durationOf(array $document): SlotDuration
    {
        return SlotDuration::from(Typed::intOrNull($document['minutes'] ?? null) ?? SlotDuration::FifteenMinutes->value);
    }
}
