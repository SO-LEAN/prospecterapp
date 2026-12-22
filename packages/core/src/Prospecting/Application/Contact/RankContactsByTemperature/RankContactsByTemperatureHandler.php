<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Contact\RankContactsByTemperature;

use Prospecter\Core\Prospecting\Application\Port\ContactsTemperaturesRetriever;
use Prospecter\Core\Prospecting\Contract\Service\RankContactsByTemperature\RankContactsByTemperature;
use Prospecter\Core\Prospecting\Contract\Service\RankContactsByTemperature\RankContactsByTemperatureOutput;
use Prospecter\Core\Prospecting\Contract\Service\RankContactsByTemperature\RankContactsByTemperatureService;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Port\Prospectors;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

final readonly class RankContactsByTemperatureHandler implements QueryHandler, RankContactsByTemperatureService
{
    private const string WARMEST = 'warmest';
    private const string COLDEST = 'coldest';

    public function __construct(private ContactsTemperaturesRetriever $contactsTemperaturesRetriever, private Prospectors $prospectors)
    {
    }

    public function __invoke(RankContactsByTemperature $query, RankContactsByTemperatureOutput $output): void
    {
        $asker = $this->prospectors->prospectorFrom(new MemberId($query->memberId));
        $temperatures = $this->contactsTemperaturesRetriever->of($asker->accountId, array_map(static fn (string $id): ContactId => new ContactId($id), $query->personIds));

        $output->present(match ($query->order) {
            self::WARMEST => $temperatures->warmestFirstAt($query->asOf, $query->temperatures),
            self::COLDEST => $temperatures->coldestFirstAt($query->asOf, $query->temperatures),
            default => $temperatures->keptAt($query->asOf, $query->temperatures),
        });
    }
}
