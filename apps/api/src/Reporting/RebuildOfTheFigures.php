<?php

declare(strict_types=1);

namespace App\Reporting;

use App\Shared\Persistence\ConditionFailed;
use Prospecter\Core\Reporting\Application\RebuildFigures\RebuildFigures;
use Prospecter\Core\Reporting\Application\RebuildFigures\RebuildFiguresHandler;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * A conflict shows that the worker is recording, so a retry waits for the recordings in flight even when the first
 * attempt did not (ADR 0209).
 */
final readonly class RebuildOfTheFigures
{
    private const int RETRIES_OF_A_CONFLICT = 3;

    public function __construct(private RebuildFiguresHandler $firstAttempt, private RebuildFiguresHandler $retry)
    {
    }

    public function run(SymfonyStyle $io): void
    {
        for ($attempt = 1;; ++$attempt) {
            try {
                ($this->handlerOf($attempt))(new RebuildFigures());

                return;
            } catch (ConditionFailed $conflict) {
                if ($attempt > self::RETRIES_OF_A_CONFLICT) {
                    throw $conflict;
                }

                $io->warning('A fact recorded during the rebuild cancelled it. Starting it again, after waiting for the recordings in flight.');
            }
        }
    }

    private function handlerOf(int $attempt): RebuildFiguresHandler
    {
        return 1 === $attempt ? $this->firstAttempt : $this->retry;
    }
}
