<?php

declare(strict_types=1);

namespace Prospecter\Core\Reporting\Application;

use Prospecter\Core\Reporting\Application\Port\ProjectionVersions;
use Prospecter\Core\Reporting\Domain\Model\Fact;
use Prospecter\Core\Reporting\Domain\Repository\FactRepository;
use Prospecter\Core\Reporting\Domain\Rule\FactSuccession;
use Prospecter\Core\Reporting\Domain\Rule\FiguresDelta;

final readonly class FactRecorder
{
    public function __construct(private FactRepository $facts, private ProjectionVersions $versions)
    {
    }

    public function record(Fact $received): void
    {
        foreach ($this->versions->live() as $version) {
            $this->recordIn($version, $received);
        }
    }

    public function recordIn(int $version, Fact $received): void
    {
        $known = $this->facts->find($version, $received);

        if (FactSuccession::replaces($received, $known)) {
            $this->facts->record($version, $received, $known, FiguresDelta::between($known, $received));
        }
    }
}
