<?php

declare(strict_types=1);

namespace Tests\App\Prospecting;

use App\Prospecting\Persistence\FollowUpKeys;
use App\Shared\Typed;
use Prospecter\Core\Prospecting\Application\FollowUpSheet;
use Prospecter\Core\Prospecting\Application\Organization\AccountFollowUps;
use Prospecter\Core\Prospecting\Application\Port\AccountFollowUpsRetriever;
use Prospecter\Core\Prospecting\Domain\Model\Channel;
use Prospecter\Core\Prospecting\Domain\Model\Direction;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeId;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeStatus;
use Prospecter\Core\Prospecting\Domain\Model\FollowUp;
use Prospecter\Core\Prospecting\Domain\Model\OpenOpportunity;
use Prospecter\Core\Prospecting\Domain\Model\OpportunityId;
use Prospecter\Core\Prospecting\Domain\Model\Organization;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Model\StartingPoint;
use Prospecter\Core\Prospecting\Domain\Model\TrackedExchange;
use Prospecter\Core\Prospecting\Domain\Repository\FollowUpRepository;
use Prospecter\Core\Prospecting\Domain\Repository\OrganizationRepository;
use Prospecter\Core\SharedKernel\Domain\Company\LegalIdentity;
use Prospecter\Core\SharedKernel\Domain\Contact\ContactDetails;
use Prospecter\Core\SharedKernel\Domain\Gesture\Gesture;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Tests\App\Base\ApiTestCase;

/**
 * The retriever reads an account's follow-ups from its partition, and names the organizations the account prospects
 * from their items, without restoring either (ADR 0088).
 */
class DynamoAccountFollowUpsRetrieverTest extends ApiTestCase
{
    public function testItReadsTheAccountsFollowUpsAndNamesTheOrganizationsItProspects(): void
    {
        $accountId = new AccountId(self::newIdentity());
        $acme = $this->prospect($accountId, 'ACME', 'SAS');
        $forgotten = new OrganizationId(self::newIdentity());
        $elsewhere = $this->prospect(new AccountId(self::newIdentity()), 'Globex', 'SA');
        $sent = new TrackedExchange(new ExchangeId(self::newIdentity()), ExchangeStatus::Done, new \DateTimeImmutable('2026-11-17 09:00 UTC'), Channel::Email, Direction::Outbound);
        self::service(FollowUpRepository::class)->save(FollowUp::of($accountId, $acme->id(), [$sent], []));
        self::service(FollowUpRepository::class)->save(FollowUp::of($accountId, $forgotten, [], []));
        self::service(FollowUpRepository::class)->save(FollowUp::of($accountId, $elsewhere->id(), [], []));
        self::service(FollowUpRepository::class)->save(FollowUp::of(new AccountId(self::newIdentity()), $acme->id(), [], []));

        $followUps = self::service(AccountFollowUpsRetriever::class)->of($accountId);

        $this->assertEqualsCanonicalizing([
            $this->sheet($acme->id()->value, new \DateTimeImmutable('2026-11-17 09:00 UTC'), 'email', 'contacted'),
            $this->sheet($forgotten->value, null, null, 'neverContacted'),
            $this->sheet($elsewhere->id()->value, null, null, 'neverContacted'),
        ], $followUps->followUps);
        $this->assertSame([$acme->id()->value => 'ACME SAS'], $followUps->names);
    }

    public function testAnAccountWithoutAFollowUpReadsNone(): void
    {
        $this->assertEquals(new AccountFollowUps([], []), self::service(AccountFollowUpsRetriever::class)->of(new AccountId(self::newIdentity())));
    }

    public function testAFollowUpKeptBeforeItsStatusTemperatureAndMissedCallReadsWithoutThem(): void
    {
        $accountId = new AccountId(self::newIdentity());
        $organization = new OrganizationId(self::newIdentity());
        $missed = new TrackedExchange(new ExchangeId(self::newIdentity()), ExchangeStatus::Missed, new \DateTimeImmutable('2026-11-18 14:00 UTC'), Channel::Call, Direction::Outbound);
        $received = new TrackedExchange(new ExchangeId(self::newIdentity()), ExchangeStatus::Done, new \DateTimeImmutable('2026-11-17 09:00 UTC'), Channel::Email, Direction::Inbound);
        self::service(FollowUpRepository::class)->save(FollowUp::of($accountId, $organization, [$received, $missed], [])->winning(new OpportunityId(self::newIdentity()))->opening(new OpenOpportunity(new OpportunityId(self::newIdentity()))));
        $item = self::tableOf('prospecting')->item(FollowUpKeys::ofAccount($accountId->value), FollowUpKeys::organization($organization->value)) ?? [];
        $document = Typed::document($item['followUp'] ?? null);
        unset($document['statusByExchanges'], $document['wonOpportunities'], $document['lastConversation'], $document['openOpportunities'], $document['missedCall']);
        self::tableOf('prospecting')->batch([['followUp' => $document] + $item]);

        $this->assertEquals([$this->sheet($organization->value, new \DateTimeImmutable('2026-11-18 14:00 UTC'), 'call', 'neverContacted')], self::service(AccountFollowUpsRetriever::class)->of($accountId)->followUps);
    }

    private function sheet(string $organizationId, ?\DateTimeImmutable $lastExchangeAt, ?string $lastExchangeChannel, string $status): FollowUpSheet
    {
        return new FollowUpSheet($organizationId, $lastExchangeAt, $lastExchangeChannel, [], 0, $status, false, null, false, null);
    }

    private function prospect(AccountId $accountId, string $corporateName, string $form): Organization
    {
        $organization = Organization::prospectedBy(new Gesture($accountId, new MemberId(self::newIdentity()), new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS)), new OrganizationId(self::newIdentity()), new StartingPoint(new LegalIdentity($corporateName, $form), new ContactDetails()));
        self::service(OrganizationRepository::class)->save($organization);

        return $organization;
    }
}
