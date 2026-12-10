<?php

declare(strict_types=1);

namespace Tests\Core\Application\Sales;

use PHPUnit\Framework\TestCase;
use Prospecter\Core\PersonalData\Contract\Event\ContactForgotten;
use Prospecter\Core\Sales\Application\Opportunity\ForgetInterlocutorOfForgottenContact\ForgetInterlocutorOfForgottenContact;
use Prospecter\Core\Sales\Application\Policy\ForgetInterlocutorOfForgottenContactPolicy;
use Tests\Core\Double\InMemoryDatabase;
use Tests\Core\Double\InMemoryOpportunitiesRetriever;
use Tests\Core\Double\InMemoryOpportunityRepository;

/**
 * When PersonalData forgets a contact, each opportunity that names it as its interlocutor gets its command (ADR 0041,
 * 0243).
 */
final class ForgetInterlocutorOfForgottenContactPolicyTest extends TestCase
{
    private const string ACCOUNT = '01960000-0000-7000-8000-000000000001';
    private const string MEMBER = '01960000-0000-7000-8000-000000000002';
    private const string CONTACT = '01960000-0000-7000-8000-000000000003';
    private const string OPPORTUNITY = '01960000-0000-7000-8000-000000000004';
    private const string ORGANIZATION = '01960000-0000-7000-8000-000000000005';
    private const string WITHOUT_INTERLOCUTOR = '01960000-0000-7000-8000-000000000006';
    private const string AT = '2026-12-14 16:30 UTC';

    private InMemoryDatabase $database;

    protected function setUp(): void
    {
        $this->database = new InMemoryDatabase();
        $opportunities = new InMemoryOpportunityRepository($this->database);
        $opportunities->save(OpenedOpportunity::with(self::OPPORTUNITY, self::ACCOUNT, self::MEMBER, self::ORGANIZATION, self::CONTACT));
        $opportunities->save(OpenedOpportunity::with(self::WITHOUT_INTERLOCUTOR, self::ACCOUNT, self::MEMBER, self::ORGANIZATION));
    }

    public function testEachOpportunityOfTheForgottenContactGetsItsCommand(): void
    {
        $this->assertEquals(
            [self::OPPORTUNITY => new ForgetInterlocutorOfForgottenContact(self::ACCOUNT, self::OPPORTUNITY, self::CONTACT, new \DateTimeImmutable(self::AT))],
            $this->policy()($this->forgetting(self::CONTACT)),
        );
    }

    public function testAContactWithoutOpportunitySendsNothing(): void
    {
        $this->assertSame([], $this->policy()($this->forgetting('01960000-0000-7000-8000-000000000007')));
    }

    private function policy(): ForgetInterlocutorOfForgottenContactPolicy
    {
        return new ForgetInterlocutorOfForgottenContactPolicy(new InMemoryOpportunitiesRetriever($this->database));
    }

    private function forgetting(string $contact): ContactForgotten
    {
        return new ContactForgotten(self::ACCOUNT, self::MEMBER, $contact, new \DateTimeImmutable(self::AT));
    }
}
