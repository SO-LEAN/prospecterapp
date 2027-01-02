<?php

declare(strict_types=1);

namespace App\Connectors\AntiCorruption;

use Prospecter\Core\Booking\Contract\Service\ViewAppointments\KeptAppointments;
use Prospecter\Core\Booking\Contract\Service\ViewAppointments\ViewAppointments;
use Prospecter\Core\Booking\Contract\Service\ViewAppointments\ViewAppointmentsService;
use Prospecter\Core\Connectors\Domain\Model\ExchangeId;
use Prospecter\Core\Connectors\Domain\Port\BookedLanguages;
use Prospecter\Core\SharedKernel\Domain\Language\Language;

/**
 * Anticorruption layer (ADR 0045, 0223). A booked exchange is its appointment: they share their id.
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
