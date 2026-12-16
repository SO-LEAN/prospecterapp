<?php

declare(strict_types=1);

namespace App\Contacts;

use Prospecter\Core\Prospecting\Application\Contact\ConsultTemperaturesOfContacts\ConsultTemperaturesOfContacts;
use Prospecter\Core\Prospecting\Application\Contact\ConsultTemperaturesOfContacts\KeptTemperaturesOfContacts;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Reads how warm the relation is with each contact in Prospecting, on the reader's clock, in one batch.
 */
final readonly class TemperaturesOfContacts
{
    public function __construct(#[Target] private QueryHandler $consultTemperaturesOfContacts, private ClockInterface $clock)
    {
    }

    /**
     * @param list<string> $contactIds
     *
     * @return array<string, string> a temperature by contact id, for every contact asked about
     */
    public function read(string $reader, array $contactIds): array
    {
        $kept = new KeptTemperaturesOfContacts();
        $this->consultTemperaturesOfContacts->__invoke(new ConsultTemperaturesOfContacts($reader, $this->clock->now(), $contactIds), $kept);

        return $kept->temperatures;
    }
}
