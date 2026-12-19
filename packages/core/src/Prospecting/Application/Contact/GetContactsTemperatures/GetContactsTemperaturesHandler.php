<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Contact\GetContactsTemperatures;

use Prospecter\Core\Prospecting\Application\Contact\ContactTemperatures;
use Prospecter\Core\Prospecting\Domain\Model\Temperature;
use Prospecter\Core\Prospecting\Domain\Port\Prospectors;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * Reads the temperatures of the reader's account's contacts.
 */
final readonly class GetContactsTemperaturesHandler implements QueryHandler
{
    public function __construct(private ContactTemperatures $contactTemperatures, private Prospectors $prospectors)
    {
    }

    public function __invoke(GetContactsTemperatures $query, GetContactsTemperaturesOutput $output): void
    {
        $prospector = $this->prospectors->prospectorFrom(new MemberId($query->prospectorId));
        $temperatures = $this->contactTemperatures->of($prospector->accountId, $query->personIds, $query->asOf);

        $output->present(array_map(static fn (Temperature $temperature): string => $temperature->value, $temperatures));
    }
}
