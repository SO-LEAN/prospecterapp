<?php

declare(strict_types=1);

namespace Tests\Core\Application\Prospecting;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Prospecter\Core\Prospecting\Application\Contact\TrackContactFollowUp\TrackContactFollowUp;
use Prospecter\Core\Prospecting\Application\Policy\TrackContactFollowUpPolicy;
use Prospecter\Core\Prospecting\Domain\Event\ContactAdded;
use Prospecter\Core\Prospecting\Domain\Event\ContactsLeftWithoutOrganization;
use Prospecter\Core\Prospecting\Domain\Event\ContactToAttachAttached;
use Prospecter\Core\Prospecting\Domain\Event\ContactToAttachHandedOver;
use Prospecter\Core\Prospecting\Domain\Event\ContactToAttachMet;
use Prospecter\Core\Prospecting\Domain\Event\ContactToAttachTransferred;
use Prospecter\Core\Prospecting\Domain\Event\InterlocutorsOfOpenOpportunitiesChanged;
use Prospecter\Core\Prospecting\Domain\Event\UnattachedContactErased;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Tests\Core\Double\InMemoryDatabase;
use Tests\Core\Double\InMemoryHeldExchangeRetriever;

/**
 * The follow-up's policy also tracks a contact again when where they stand in the contacts' list changes.
 */
final class TrackContactFollowUpPolicyOnStandingsTest extends TestCase
{
    private const string ACCOUNT = '01900000-0000-7000-8000-000000000001';
    private const string MEMBER = '01900000-0000-7000-8000-000000000002';
    private const string ORGANIZATION = '01900000-0000-7000-8000-000000000003';
    private const string ADA = '01900000-0000-7000-8000-000000000004';
    private const string GRACE = '01900000-0000-7000-8000-000000000005';
    private const string AT = '2026-12-01 10:00';

    /**
     * @return iterable<string, array{ContactAdded|ContactToAttachMet|ContactToAttachAttached|ContactToAttachTransferred|ContactToAttachHandedOver|UnattachedContactErased}>
     */
    public static function eventsAboutAda(): iterable
    {
        $account = new AccountId(self::ACCOUNT);
        $member = new MemberId(self::MEMBER);
        $ada = new ContactId(self::ADA);
        $at = new \DateTimeImmutable(self::AT);

        yield 'added to an organization' => [new ContactAdded($account, $member, new OrganizationId(self::ORGANIZATION), $ada, $at)];
        yield 'met while to attach' => [new ContactToAttachMet($account, $member, $ada, $at)];
        yield 'attached' => [new ContactToAttachAttached($account, $member, $ada, new OrganizationId(self::ORGANIZATION), $at)];
        yield 'transferred' => [new ContactToAttachTransferred($account, $member, $ada, $member, $at)];
        yield 'handed over' => [new ContactToAttachHandedOver($account, $member, $ada, $at)];
        yield 'erased unattached' => [new UnattachedContactErased($account, $member, $ada, $at)];
    }

    #[DataProvider('eventsAboutAda')]
    public function testAChangeInWhatTheAccountKnowsOfAContactTracksThem(ContactAdded|ContactToAttachMet|ContactToAttachAttached|ContactToAttachTransferred|ContactToAttachHandedOver|UnattachedContactErased $event): void
    {
        $this->assertEquals([self::ADA => new TrackContactFollowUp(accountId: self::ACCOUNT, contactId: self::ADA, exchangeId: null, executedAt: new \DateTimeImmutable(self::AT))], new TrackContactFollowUpPolicy(new InMemoryHeldExchangeRetriever(new InMemoryDatabase()))($event));
    }

    public function testContactsLeftWithoutOrganizationAreEachTracked(): void
    {
        $left = new ContactsLeftWithoutOrganization(new AccountId(self::ACCOUNT), new MemberId(self::MEMBER), new OrganizationId(self::ORGANIZATION), [new ContactId(self::ADA), new ContactId(self::GRACE)], new \DateTimeImmutable(self::AT));

        $this->assertEquals([
            self::ADA => new TrackContactFollowUp(accountId: self::ACCOUNT, contactId: self::ADA, exchangeId: null, executedAt: new \DateTimeImmutable(self::AT)),
            self::GRACE => new TrackContactFollowUp(accountId: self::ACCOUNT, contactId: self::GRACE, exchangeId: null, executedAt: new \DateTimeImmutable(self::AT)),
        ], new TrackContactFollowUpPolicy(new InMemoryHeldExchangeRetriever(new InMemoryDatabase()))($left));
    }

    public function testTheInterlocutorsAnOpenOpportunityNamesOrNoLongerNamesAreEachTracked(): void
    {
        $changed = new InterlocutorsOfOpenOpportunitiesChanged(new AccountId(self::ACCOUNT), new OrganizationId(self::ORGANIZATION), [new ContactId(self::ADA), new ContactId(self::GRACE)], new \DateTimeImmutable(self::AT));

        $this->assertEquals([
            self::ADA => new TrackContactFollowUp(accountId: self::ACCOUNT, contactId: self::ADA, exchangeId: null, executedAt: new \DateTimeImmutable(self::AT)),
            self::GRACE => new TrackContactFollowUp(accountId: self::ACCOUNT, contactId: self::GRACE, exchangeId: null, executedAt: new \DateTimeImmutable(self::AT)),
        ], new TrackContactFollowUpPolicy(new InMemoryHeldExchangeRetriever(new InMemoryDatabase()))($changed));
    }
}
