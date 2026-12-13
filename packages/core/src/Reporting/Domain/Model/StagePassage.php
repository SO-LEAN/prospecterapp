<?php

declare(strict_types=1);

namespace Prospecter\Core\Reporting\Domain\Model;

/**
 * A stage an opportunity went through and left, with the time it spent there.
 */
final readonly class StagePassage
{
    public function __construct(
        public string $stage,
        public int $seconds,
    ) {
    }

    /**
     * @param list<string>             $stages    the stages the opportunity entered, in order, by their codes
     * @param list<\DateTimeImmutable> $enteredAt the moment it entered each of them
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
