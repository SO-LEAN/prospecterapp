<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Contract\Service\RankContactsByTemperature;

/**
 * Ranks some of the asker's account's contacts by how warm the relation with them is (ADR 0089). `asOf` is the moment
 * of reading, on the asker's clock: a temperature cools down with it.
 */
final readonly class RankContactsByTemperature
{
    /**
     * @param list<string> $personIds    in the order kept on a tie
     * @param string       $order        newest keeps the order given, warmest puts the warmest first, coldest the coldest
     * @param list<string> $temperatures only the persons with one of these temperatures, none keeps them all
     */
    public function __construct(
        public string $memberId,
        public \DateTimeImmutable $asOf,
        public array $personIds,
        public string $order,
        public array $temperatures,
    ) {
    }
}
