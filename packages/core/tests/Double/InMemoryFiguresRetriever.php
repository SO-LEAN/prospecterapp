<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\Reporting\Application\ConsultFigures\FiguresResponse;
use Prospecter\Core\Reporting\Application\ConsultFigures\OpportunityFigures;
use Prospecter\Core\Reporting\Application\Port\FiguresRetriever;
use Prospecter\Core\Reporting\Domain\Model\Month;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

/**
 * Reads the counters that the in-memory fact repository wrote, as the adapter reads the figures' items.
 */
final readonly class InMemoryFiguresRetriever implements FiguresRetriever
{
    public function __construct(private InMemoryDatabase $database)
    {
    }

    public function of(int $version, AccountId $accountId, Month $month): FiguresResponse
    {
        $figure = fn (string $name): int => $this->database->figure($version, $accountId->value, $name);

        return new FiguresResponse(
            $figure(InMemoryFactRepository::ACTIVE_ORGANIZATIONS),
            $figure(InMemoryFactRepository::LOCATED_ORGANIZATIONS),
            $figure(InMemoryFactRepository::CONTACTS),
            $figure(InMemoryFactRepository::EXCHANGES),
            $month,
            $this->database->figuresStartingWith($version, $accountId->value, InMemoryFactRepository::EXCHANGES_OF_THE_MONTH),
            $this->database->figuresStartingWith($version, $accountId->value, InMemoryFactRepository::LOCATED_IN_THE_REGION),
            new OpportunityFigures(
                $figure(InMemoryFactRepository::WON_OPPORTUNITIES),
                $figure(InMemoryFactRepository::LOST_OPPORTUNITIES),
                $this->database->figuresStartingWith($version, $accountId->value, InMemoryFactRepository::LOST_FOR_THE_REASON),
                $this->database->figuresStartingWith($version, $accountId->value, InMemoryFactRepository::SECONDS_IN_THE_STAGE),
                $this->database->figuresStartingWith($version, $accountId->value, InMemoryFactRepository::PASSAGES_IN_THE_STAGE),
            ),
        );
    }
}
