<?php

declare(strict_types=1);

namespace App\Dashboard\Resource;

/**
 * What my opportunities teach: how many were won and lost, the share of the closed ones that were won in percent (null
 * before one is closed, the open ones never count), each stage's average time in the order of the pipeline, and the
 * loss reasons, the most frequent first.
 */
final readonly class OpportunityFiguresResource
{
    /**
     * @param list<StageFigureResource>      $stages      the five stages, in the order a deal goes through them
     * @param list<LossReasonFigureResource> $lossReasons the most frequent first
     */
    public function __construct(
        public int $won,
        public int $lost,
        public ?int $conversionRate,
        public array $stages,
        public array $lossReasons,
    ) {
    }
}
