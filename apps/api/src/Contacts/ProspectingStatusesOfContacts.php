<?php

declare(strict_types=1);

namespace App\Contacts;

use Prospecter\Core\Prospecting\Application\Contact\ConsultProspectingStatusesOfContacts\ConsultProspectingStatusesOfContacts;
use Prospecter\Core\Prospecting\Application\Contact\ConsultProspectingStatusesOfContacts\KeptProspectingStatusesOfContacts;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Reads where the reader's account stands with each contact in Prospecting, in one batch (ADR 0103).
 */
final readonly class ProspectingStatusesOfContacts
{
    public function __construct(#[Target] private QueryHandler $consultProspectingStatusesOfContacts)
    {
    }

    /**
     * @param list<string> $contactIds
     *
     * @return array<string, string> a prospecting status by contact id, for every contact asked about
     */
    public function read(string $reader, array $contactIds): array
    {
        $kept = new KeptProspectingStatusesOfContacts();
        $this->consultProspectingStatusesOfContacts->__invoke(new ConsultProspectingStatusesOfContacts($reader, $contactIds), $kept);

        return $kept->statuses;
    }
}
