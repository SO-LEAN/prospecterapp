<?php

declare(strict_types=1);

namespace Prospecter\Core\Reporting\Application\ViewFigures;

final readonly class OpportunityFigures
{
    private const array STAGES = ['discovery', 'qualification', 'proposal', 'clientInterviews', 'negotiation'];
    private const int SECONDS_A_DAY = 86400;
    private const int DECIMALS = 1;

    public ?int $conversionRate;

    /** @var list<StageFigure> */
    public array $stages;

    /** @var list<LossReasonFigure> */
    public array $lossReasons;

    /**
     * @param array<string, int> $lossReasons
     * @param array<string, int> $secondsByStage
     * @param array<string, int> $passagesByStage
     */
    public function __construct(
        public int $won = 0,
        public int $lost = 0,
        array $lossReasons = [],
        array $secondsByStage = [],
        array $passagesByStage = [],
    ) {
        $this->conversionRate = self::conversionRateOf($won, $lost);
        $this->stages = array_map(static fn (string $stage): StageFigure => self::stageFigure($stage, $secondsByStage[$stage] ?? 0, $passagesByStage[$stage] ?? 0), self::STAGES);
        $this->lossReasons = self::mostFrequentFirst($lossReasons);
    }

    /**
     * @param array<string, int> $lossReasons
     *
     * @return list<LossReasonFigure>
     */
    private static function mostFrequentFirst(array $lossReasons): array
    {
        $reasons = [];

        foreach (array_filter($lossReasons) as $reason => $opportunities) {
            $reasons[] = new LossReasonFigure((string) $reason, $opportunities);
        }

        usort($reasons, static fn (LossReasonFigure $one, LossReasonFigure $another): int => [$another->opportunities, $one->reason] <=> [$one->opportunities, $another->reason]);

        return $reasons;
    }

    private static function stageFigure(string $stage, int $seconds, int $passages): StageFigure
    {
        return new StageFigure($stage, $passages, 0 === $passages ? null : round($seconds / $passages / self::SECONDS_A_DAY, self::DECIMALS));
    }

    private static function conversionRateOf(int $won, int $lost): ?int
    {
        $closed = $won + $lost;

        return 0 === $closed ? null : (int) round(100 * $won / $closed);
    }
}
