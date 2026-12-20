<?php

declare(strict_types=1);

namespace App\Consistency;

use Prospecter\Core\Prospecting\Application\Agenda\ViewWhatIsToProcess\KeptWhatIsToProcess;
use Prospecter\Core\Prospecting\Application\Agenda\ViewWhatIsToProcess\ViewWhatIsToProcess;
use Prospecter\Core\Prospecting\Application\Organization\SearchProspectedOrganizations\KeptOrganizationPage;
use Prospecter\Core\Prospecting\Application\Organization\SearchProspectedOrganizations\SearchProspectedOrganizations;
use Prospecter\Core\Prospecting\Application\Organization\ViewWhoToFollowUp\KeptWhoToFollowUp;
use Prospecter\Core\Prospecting\Application\Organization\ViewWhoToFollowUp\ViewWhoToFollowUp;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Measures what the follow-ups' reads cost, to decide whether a materialized view should serve them. It counts each
 * account's organizations and follow-ups without reading them. It then reads, as a member of the largest account, the
 * lists that load all its follow-ups, and measures each read. It shows only counts and measures, never what was read.
 */
#[AsCommand(name: 'app:follow-ups:measure', description: 'Measure the accounts\' sizes and what the reads of the largest one\'s follow-ups cost')]
final readonly class MeasureFollowUpReadsCommand
{
    private const array SIZE_COLUMNS = ['Accounts', 'Organizations', 'Follow-ups'];
    private const array READ_COLUMNS = ['Read', 'Milliseconds', 'Requests', 'Capacity units'];
    private const string LAST_EXCHANGE_FIRST = 'lastExchangeDescending';

    public function __construct(
        private ContextTables $tables,
        private ReadMeter $meter,
        #[Target]
        private QueryHandler $searchProspectedOrganizations,
        #[Target]
        private QueryHandler $viewWhoToFollowUp,
        #[Target]
        private QueryHandler $viewWhatIsToProcess,
        private ClockInterface $clock,
    ) {
    }

    public function __invoke(SymfonyStyle $io): int
    {
        $sizes = new AccountSizes(array_map($this->sizeOf(...), $this->tables->accounts()));
        $largest = $sizes->largest();

        $io->writeln(sprintf('%d account(s); the largest is %s.', $sizes->count(), $largest?->accountId));
        $io->table(self::SIZE_COLUMNS, [
            ['Largest', $largest?->organizations, $largest?->followUps],
            ['Median', $sizes->medianOrganizations(), $sizes->medianFollowUps()],
            ['Total', $sizes->totalOrganizations(), $sizes->totalFollowUps()],
        ]);

        if (null !== $largest) {
            $this->measureTheReadsOf($largest->accountId, $io);
        }

        return Command::SUCCESS;
    }

    private function measureTheReadsOf(string $accountId, SymfonyStyle $io): void
    {
        $member = $this->tables->membersOf($accountId)[0] ?? null;
        $followUps = self::rowOf('Its follow-ups', $this->meter->measure(fn (): array => $this->tables->followUpsOf($accountId)));

        if (null === $member) {
            $io->table(self::READ_COLUMNS, [$followUps]);
            $io->warning('No member of the largest account to read its lists as.');

            return;
        }

        $io->table(self::READ_COLUMNS, [$followUps, ...$this->listsReadAs($member)]);
    }

    /**
     * @return list<list<string>>
     */
    private function listsReadAs(string $member): array
    {
        $now = $this->clock->now();

        return [
            self::rowOf('Organizations by last exchange', $this->meter->measure(fn () => $this->searchProspectedOrganizations->__invoke(new SearchProspectedOrganizations($member, $now, order: self::LAST_EXCHANGE_FIRST), new KeptOrganizationPage()))),
            self::rowOf('Who to follow up', $this->meter->measure(fn () => $this->viewWhoToFollowUp->__invoke(new ViewWhoToFollowUp($member, $now), new KeptWhoToFollowUp()))),
            self::rowOf('What is to process', $this->meter->measure(fn () => $this->viewWhatIsToProcess->__invoke(new ViewWhatIsToProcess($member, $now), new KeptWhatIsToProcess()))),
        ];
    }

    /**
     * @return list<string>
     */
    private static function rowOf(string $read, ReadMeasure $measure): array
    {
        return [$read, sprintf('%.1f', $measure->milliseconds), (string) $measure->requests, (string) $measure->capacityUnits];
    }

    private function sizeOf(string $accountId): AccountSize
    {
        return new AccountSize($accountId, $this->tables->countOrganizationsOf($accountId), $this->tables->countFollowUpsOf($accountId));
    }
}
