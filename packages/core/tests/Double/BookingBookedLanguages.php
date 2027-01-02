<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\Booking\Contract\Service\ViewAppointments\KeptAppointments;
use Prospecter\Core\Booking\Contract\Service\ViewAppointments\ViewAppointments;
use Prospecter\Core\Booking\Contract\Service\ViewAppointments\ViewAppointmentsService;
use Prospecter\Core\Connectors\Domain\Model\ExchangeId;
use Prospecter\Core\Connectors\Domain\Port\BookedLanguages;
use Prospecter\Core\SharedKernel\Domain\Language\Language;

/**
 * The API's anticorruption layer, with the same code. A booked exchange is its appointment: they share their id.
 */
final readonly class BookingBookedLanguages implements BookedLanguages
{
    public function __construct(private ViewAppointmentsService $viewAppointmentsService)
    {
    }

    public function languageOf(ExchangeId $exchange): ?Language
    {
        $kept = new KeptAppointments();
        ($this->viewAppointmentsService)(new ViewAppointments([$exchange->value]), $kept);
        $language = ($kept->appointments[0] ?? null)?->language;

        return null === $language ? null : Language::ofCode($language);
    }
}
