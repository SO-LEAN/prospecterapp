<?php

declare(strict_types=1);

namespace App\Contacts;

use Prospecter\Core\Prospecting\Application\Contact\GetContactsTemperatures\GetContactsTemperatures;
use Prospecter\Core\Prospecting\Application\Contact\GetContactsTemperatures\KeptContactsTemperatures;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Target;

final readonly class ContactsTemperatures
{
    public function __construct(#[Target] private QueryHandler $getContactsTemperatures, private ClockInterface $clock)
    {
    }

    /**
     * @param list<string> $contactIds
     *
     * @return array<string, string> a temperature by contact id, for every contact asked about
     */
    public function read(string $reader, array $contactIds): array
    {
        $kept = new KeptContactsTemperatures();
        $query = new GetContactsTemperatures($reader, $this->clock->now(), $contactIds);
        $this->getContactsTemperatures->__invoke($query, $kept);

        return $kept->temperatures->at($query->asOf);
    }
}
