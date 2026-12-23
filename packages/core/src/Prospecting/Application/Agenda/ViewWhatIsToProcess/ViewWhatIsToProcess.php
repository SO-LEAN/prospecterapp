<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Agenda\ViewWhatIsToProcess;

final readonly class ViewWhatIsToProcess
{
    /**
     * @param \DateTimeImmutable $at on the reader's clock
     */
    public function __construct(
        public string $prospectorId,
        public \DateTimeImmutable $at,
    ) {
    }
}
