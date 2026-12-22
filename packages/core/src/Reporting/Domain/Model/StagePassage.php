<?php

declare(strict_types=1);

namespace Prospecter\Core\Reporting\Domain\Model;

final readonly class StagePassage
{
    public function __construct(
        public string $stage,
        public int $seconds,
    ) {
    }

    /**
     * @param list<string>             $stages
     * @param list<\DateTimeImmutable> $enteredAt
     *
     * @return list<self>
     */
    public static function through(array $stages, array $enteredAt, ?\DateTimeImmutable $closedAt): array
    {
        $leftAt = [...array_slice($enteredAt, 1), $closedAt];
        $passages = [];

        foreach ($stages as $entry => $stage) {
            if (null !== $leftAt[$entry]) {
                $passages[] = new self($stage, $leftAt[$entry]->getTimestamp() - $enteredAt[$entry]->getTimestamp());
            }
        }

        return $passages;
    }
}
