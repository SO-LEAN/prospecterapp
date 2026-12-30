<?php

declare(strict_types=1);

namespace Tests\Core\Application\Campaigns;

use PHPUnit\Framework\TestCase;
use Prospecter\Core\Campaigns\Application\Policy\ForgetRecipientOfForgottenContactPolicy;
use Prospecter\Core\Campaigns\Application\Recipient\ForgetRecipientOfForgottenContact\ForgetRecipientOfForgottenContact;
use Prospecter\Core\Campaigns\Domain\Model\Campaign;
use Prospecter\Core\Campaigns\Domain\Model\CampaignBrief;
use Prospecter\Core\Campaigns\Domain\Model\CampaignId;
use Prospecter\Core\Campaigns\Domain\Model\CampaignName;
use Prospecter\Core\Campaigns\Domain\Model\Channel;
use Prospecter\Core\Campaigns\Domain\Model\ContactTags;
use Prospecter\Core\Campaigns\Domain\Model\MessageTemplate;
use Prospecter\Core\Campaigns\Domain\Model\Reach;
use Prospecter\Core\Campaigns\Domain\Model\Tag;
use Prospecter\Core\Campaigns\Domain\Model\Targeting;
use Prospecter\Core\PersonalData\Contract\Event\ContactForgotten;
use Prospecter\Core\SharedKernel\Domain\Gesture\Gesture;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Tests\Core\Double\InMemoryCampaignRepository;
use Tests\Core\Double\InMemoryCampaignSheetRetriever;
use Tests\Core\Double\InMemoryContactTagsRetriever;
use Tests\Core\Double\InMemoryDatabase;
use Tests\Core\Double\InMemoryTaggedContactsRetriever;

class ForgetRecipientOfForgottenContactPolicyTest extends TestCase
{
    private const string ACCOUNT = '01960000-0000-7000-8000-000000000001';
    private const string MEMBER = '01960000-0000-7000-8000-000000000002';
    private const string CONTACT = '01960000-0000-7000-8000-000000000003';
    private const string ANOTHER_CONTACT = '01960000-0000-7000-8000-000000000004';
    private const string RELAUNCH = '01960000-0000-7000-8000-000000000005';
    private const string NEWSLETTER = '01960000-0000-7000-8000-000000000006';
    private const string ELSEWHERE = '01960000-0000-7000-8000-000000000007';
    private const string THEIR_ORGANIZATION = '01960000-0000-7000-8000-000000000008';
    private const string AT = '2026-11-23 09:00 UTC';

    private InMemoryDatabase $database;

    protected function setUp(): void
    {
        $this->database = new InMemoryDatabase();
    }

    public function testAForgottenContactLeavesEachCampaignKeepingItByItsOwnCommand(): void
    {
        $this->frozen(self::RELAUNCH, self::CONTACT, self::ANOTHER_CONTACT);
        $this->frozen(self::NEWSLETTER, self::CONTACT);
        $this->frozen(self::ELSEWHERE, self::ANOTHER_CONTACT);

        $this->assertEquals([
            self::RELAUNCH => $this->forgetting(self::RELAUNCH),
            self::NEWSLETTER => $this->forgetting(self::NEWSLETTER),
        ], $this->policy()($this->contactForgotten()));
    }

    public function testAContactInNoCampaignSendsNothing(): void
    {
        $this->assertSame([], $this->policy()($this->contactForgotten()));
    }

    private function policy(): ForgetRecipientOfForgottenContactPolicy
    {
        return new ForgetRecipientOfForgottenContactPolicy(new InMemoryCampaignSheetRetriever($this->database, new InMemoryTaggedContactsRetriever($this->database, new InMemoryContactTagsRetriever($this->database))));
    }

    private function contactForgotten(): ContactForgotten
    {
        return new ContactForgotten(self::ACCOUNT, self::MEMBER, self::CONTACT, new \DateTimeImmutable(self::AT));
    }

    private function forgetting(string $campaign): ForgetRecipientOfForgottenContact
    {
        return new ForgetRecipientOfForgottenContact(self::ACCOUNT, $campaign, self::CONTACT, new \DateTimeImmutable(self::AT));
    }

    private function frozen(string $id, string ...$recipients): void
    {
        $at = new \DateTimeImmutable(self::AT);
        $campaign = Campaign::prepare(
            new Gesture(new AccountId(self::ACCOUNT), new MemberId(self::MEMBER), $at),
            new CampaignId($id),
            new CampaignBrief(CampaignName::of('Relance '.$id), Targeting::by(Channel::Email, ['#IT_SERVICES_FIRM']), MessageTemplate::of('Bonjour {firstName}', 'Une question', Channel::Email)),
        );
        $reachedByEmail = ContactTags::of([Tag::written('#IT_SERVICES_FIRM')], [self::THEIR_ORGANIZATION => []], new Reach(true, false, false, false), []);
        $campaign->freeze(array_fill_keys($recipients, $reachedByEmail), new MemberId(self::MEMBER), $at);

        new InMemoryCampaignRepository($this->database)->save($campaign);
    }
}
