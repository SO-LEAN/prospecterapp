<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Contact\RankContactsByTemperature;

use Prospecter\Core\Prospecting\Application\Contact\ContactTemperatures;
use Prospecter\Core\Prospecting\Contract\Service\RankContactsByTemperature\RankContactsByTemperature;
use Prospecter\Core\Prospecting\Contract\Service\RankContactsByTemperature\RankContactsByTemperatureOutput;
use Prospecter\Core\Prospecting\Contract\Service\RankContactsByTemperature\RankContactsByTemperatureService;
use Prospecter\Core\Prospecting\Domain\Model\Temperature;
use Prospecter\Core\Prospecting\Domain\Port\Prospectors;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * Keeps the contacts with the temperatures asked, and ranks them: the warmest or the coldest first. A tie keeps the
 * given order.
 */
final readonly class RankContactsByTemperatureHandler implements QueryHandler, RankContactsByTemperatureService
{
    private const string WARMEST = 'warmest';
    private const string COLDEST = 'coldest';

    public function __construct(private ContactTemperatures $contactTemperatures, private Prospectors $prospectors)
    {
    }

    public function __invoke(RankContactsByTemperature $query, RankContactsByTemperatureOutput $output): void
    {
        $asker = $this->prospectors->prospectorFrom(new MemberId($query->memberId));
        $temperatures = $this->contactTemperatures->of($asker->accountId, $query->personIds, $query->asOf);
        $kept = [] === $query->temperatures ? $temperatures : array_filter($temperatures, static fn (Temperature $temperature): bool => in_array($temperature->value, $query->temperatures, true));

        $output->present(array_map(strval(...), array_keys(self::inTheOrder($kept, $query->order))));
    }

    /**
     * @param array<string, Temperature> $temperatures
     *
     * @return array<string, Temperature>
     */
    private static function inTheOrder(array $temperatures, string $order): array
    {
        $direction = match ($order) {
            self::WARMEST => 1,
            self::COLDEST => -1,
            default => 0,
        };
        uasort($temperatures, static fn (Temperature $one, Temperature $other): int => $direction * ($one->coldness() <=> $other->coldness()));

        return $temperatures;
    }
}
