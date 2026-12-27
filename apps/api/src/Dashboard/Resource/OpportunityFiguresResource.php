<?php

declare(strict_types=1);

namespace App\Dashboard\Resource;

final readonly class OpportunityFiguresResource
{
    /**
     * @param list<StageFigureResource>      $stages
     * @param list<LossReasonFigureResource> $lossReasons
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
