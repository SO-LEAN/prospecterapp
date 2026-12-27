<?php

declare(strict_types=1);

namespace Tests\Core\Application\Prospecting;

use PHPUnit\Framework\TestCase;
use Prospecter\Core\Prospecting\Application\Contact\ContactFollowUpTracker;
use Prospecter\Core\Prospecting\Application\LatestExchanges;
use Prospecter\Core\Prospecting\Application\Organization\FollowUpTracker;
use Prospecter\Core\Prospecting\Application\Organization\RebuildFollowUps\RebuildFollowUps;
use Prospecter\Core\Prospecting\Application\Organization\RebuildFollowUps\RebuildFollowUpsHandler;
use Prospecter\Core\Prospecting\Application\Port\ContactsWithExchangesRetriever;
use Prospecter\Core\Prospecting\Application\Port\KnownContactsRetriever;
use Prospecter\Core\Prospecting\Application\Port\ProspectedOrganizationsRetriever;
use Prospecter\Core\Sales\Application\Facts\ListOpportunityFacts\ListOpportunityFactsHandler;
use Prospecter\Core\SharedKernel\Application\Port\UnitOfWork;
use Tests\Core\Double\InMemoryContactFollowUpRepository;
use Tests\Core\Double\InMemoryContactsTemperaturesRetriever;
use Tests\Core\Double\InMemoryContactsToAttachRetriever;
use Tests\Core\Double\InMemoryDatabase;
use Tests\Core\Double\InMemoryFollowUpRepository;
use Tests\Core\Double\InMemoryFollowUpSourceRetriever;
use Tests\Core\Double\InMemoryHeldExchangeRetriever;
use Tests\Core\Double\InMemoryOpportunityFactsRetriever;
use Tests\Core\Double\InMemoryOrganizationOfContactRetriever;
use Tests\Core\Double\InMemoryOrganizationRepository;
use Tests\Core\Double\InMemoryToDoListRetriever;
use Tests\Core\Double\SalesReportedOpportunities;
use Tests\Core\Double\SynchronousEvents;

/**
 * A unit of work writes at most 100 items, and a rebuild writes a follow-up for every organization and every contact
 * of every account.
 */
final class RebuildFollowUpsHandlerTest extends TestCase
{
    public const string ACCOUNT = '01960000-0000-7000-8000-000000000001';

    public function testEachOrganizationsAndEachContactsFollowUpIsRebuiltInItsOwnUnitOfWork(): void
    {
        $units = new class implements UnitOfWork {
            public int $committed = 0;
            public int $open = 0;

            public function begin(): void
            {
                ++$this->open;
            }

            public function commit(): void
            {
                ++$this->committed;
            }

            public function discard(): void
            {
                --$this->open;
            }
        };

        $this->handler($units)(new RebuildFollowUps(new \DateTimeImmutable('2026-11-25 09:00 UTC')));

        $this->assertSame([3 + 3, 0], [$units->committed, $units->open], 'Three organizations, then three contacts, one of them named by two exchanges and by an organization');
    }

    private function handler(UnitOfWork $units): RebuildFollowUpsHandler
    {
        $database = new InMemoryDatabase();
        $organizations = new class implements ProspectedOrganizationsRetriever {
            public function all(): iterable
            {
                yield '01960000-0000-7000-8000-000000000003' => RebuildFollowUpsHandlerTest::ACCOUNT;
                yield '01960000-0000-7000-8000-000000000004' => RebuildFollowUpsHandlerTest::ACCOUNT;
                yield '01960000-0000-7000-8000-000000000005' => RebuildFollowUpsHandlerTest::ACCOUNT;
            }
        };
        $tracker = new FollowUpTracker(new InMemoryFollowUpSourceRetriever($database), new LatestExchanges(new InMemoryHeldExchangeRetriever($database)), new InMemoryToDoListRetriever($database), new InMemoryFollowUpRepository($database), new InMemoryOrganizationRepository($database), new SynchronousEvents());

        $contacts = new class implements ContactsWithExchangesRetriever {
            public function all(): iterable
            {
                yield '01960000-0000-7000-8000-000000000006' => RebuildFollowUpsHandlerTest::ACCOUNT;
                yield '01960000-0000-7000-8000-000000000007' => RebuildFollowUpsHandlerTest::ACCOUNT;
                yield '01960000-0000-7000-8000-000000000006' => RebuildFollowUpsHandlerTest::ACCOUNT;
            }
        };
        $knownContacts = new class implements KnownContactsRetriever {
            public function all(): iterable
            {
                yield '01960000-0000-7000-8000-000000000006' => RebuildFollowUpsHandlerTest::ACCOUNT;
                yield '01960000-0000-7000-8000-000000000008' => RebuildFollowUpsHandlerTest::ACCOUNT;
            }
        };
        $contactTracker = new ContactFollowUpTracker(new InMemoryFollowUpSourceRetriever($database), new LatestExchanges(new InMemoryHeldExchangeRetriever($database)), new InMemoryContactFollowUpRepository($database), new InMemoryOrganizationOfContactRetriever($database), new InMemoryContactsToAttachRetriever($database), new InMemoryContactsTemperaturesRetriever($database), new SynchronousEvents());

        return new RebuildFollowUpsHandler($organizations, $tracker, $units, new SalesReportedOpportunities(new ListOpportunityFactsHandler(new InMemoryOpportunityFactsRetriever($database))), $contacts, $knownContacts, $contactTracker);
    }
}
