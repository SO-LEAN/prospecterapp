<?php

declare(strict_types=1);

namespace Tests\App\Api;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Prospecter\Core\Accounts\Domain\Model\Role;
use Tests\App\Base\ApiTestCase;
use Tests\App\Base\DeliversThroughTheOutbox;
use Tests\App\Base\ReadsResources;

/**
 * The contacts carrying every tag chosen, their own, inherited and automatic alike, newest first and counted
 * (Campaigns, then PersonalData reading them as their reader may).
 */
#[Group('api')]
class TaggedContactsApiTest extends ApiTestCase
{
    use DeliversThroughTheOutbox;
    use ReadsResources;

    /** The most contacts a slice of the search holds. */
    private const int PAGE = 20;

    private string $organization;
    private string $ada;
    private string $grace;

    protected function setUp(): void
    {
        parent::setUp();
        $this->login();
        $this->organization = self::stringAt($this->requestJson('POST', '/api/organizations', ['legalIdentity' => ['corporateName' => 'ACME']]), 'id');
        $this->requestJson('POST', '/api/organizations/'.$this->organization.'/tags', ['tags' => ['#CAMPAIGN_149']]);
        $this->ada = $this->aContact('Ada', 'Lovelace', ['email' => 'ada@acme.test']);
        $this->grace = $this->aContact('Grace', 'Hopper', []);
    }

    protected function tearDown(): void
    {
        $this->deliverAsTheTestsDo();
        parent::tearDown();
    }

    public function testTheContactsCarryingEveryTagChosenAreFoundNewestFirstAndCounted(): void
    {
        $found = $this->requestJson('GET', '/api/tagged-contacts?tags=CAMPAIGN_149');

        $this->assertResponseStatusCodeSame(200);
        $this->assertSame([$this->grace, $this->ada], array_column(self::recordsAt($found, 'items'), 'id'));
        $this->assertSame(2, $found['found']);
        $this->assertSame(['firstName' => 'Grace', 'lastName' => 'Hopper'], self::valueAt($found, 'items', 0, 'name'));
        $this->assertSame(['ACME'], array_column(self::recordsAt($found, 'items', 0, 'organizations'), 'name'));
        $this->assertSame(['own' => [], 'inherited' => [['name' => '#CAMPAIGN_149', 'from' => [$this->organization], 'geographic' => false]], 'automatic' => [], 'toAttach' => false], self::valueAt($found, 'items', 0, 'tags'));
        $this->assertSame(['#EMAIL'], self::valueAt($found, 'items', 1, 'tags', 'automatic'));
        $this->assertSame(['href' => '/api/tagged-contacts?tags=CAMPAIGN_149', 'method' => 'GET'], self::valueAt($found, '_links', 'self'));
        $this->assertArrayNotHasKey('next', self::recordAt($found, '_links'));

        $both = $this->requestJson('GET', '/api/tagged-contacts?tags=CAMPAIGN_149,EMAIL');

        $this->assertSame([$this->ada], array_column(self::recordsAt($both, 'items'), 'id'));
        $this->assertSame(1, $both['found']);
    }

    public function testAContactIsFoundByTheTagOfTheirProspectingStatus(): void
    {
        $this->assertSame([$this->grace, $this->ada], array_column(self::recordsAt($this->requestJson('GET', '/api/tagged-contacts?tags=CAMPAIGN_149,NEVER_CONTACTED'), 'items'), 'id'));

        $this->requestJson('POST', '/api/contacts/'.$this->ada.'/exchanges', ['channel' => 'call', 'direction' => 'outbound', 'occurredAt' => '2026-10-14T08:00:00+00:00']);

        $this->assertSame([$this->ada], array_column(self::recordsAt($this->requestJson('GET', '/api/tagged-contacts?tags=CAMPAIGN_149,IN_CONVERSATION'), 'items'), 'id'));
        $this->assertSame([$this->grace], array_column(self::recordsAt($this->requestJson('GET', '/api/tagged-contacts?tags=CAMPAIGN_149,NEVER_CONTACTED'), 'items'), 'id'));
    }

    public function testTheNextSliceStartsAfterTheCursor(): void
    {
        $after = $this->requestJson('GET', '/api/tagged-contacts?tags=CAMPAIGN_149&after='.$this->grace);

        $this->assertResponseStatusCodeSame(200);
        $this->assertSame([$this->ada], array_column(self::recordsAt($after, 'items'), 'id'));
        $this->assertSame(2, $after['found']);
    }

    public function testMoreContactsThanAPageLinkTheNextSliceAfterTheLastOne(): void
    {
        foreach (range(1, self::PAGE - 1) as $rank) {
            $this->aContact('Contact', 'N'.$rank, []);
        }

        $first = $this->requestJson('GET', '/api/tagged-contacts?tags=CAMPAIGN_149');
        $last = self::stringAt($first, 'items', self::PAGE - 1, 'id');

        $this->assertCount(self::PAGE, self::recordsAt($first, 'items'));
        $this->assertSame(['href' => '/api/tagged-contacts?tags=CAMPAIGN_149&after='.$last, 'method' => 'GET'], self::valueAt($first, '_links', 'next'));
        $this->assertSame([$this->ada], array_column(self::recordsAt($this->requestJson('GET', self::stringAt($first, '_links', 'next', 'href')), 'items'), 'id'));
    }

    public function testAContactForgottenIsNoLongerFound(): void
    {
        $this->requestJson('DELETE', '/api/contacts/'.$this->ada);

        $this->assertSame([$this->grace], array_column(self::recordsAt($this->requestJson('GET', '/api/tagged-contacts?tags=CAMPAIGN_149'), 'items'), 'id'));
    }

    public function testAContactJustErasedIsLeftOutBeforeCampaignsForgetsTheirTags(): void
    {
        $this->deliverThroughTheOutbox();

        $this->requestJson('DELETE', '/api/contacts/'.$this->ada);

        $this->assertSame([$this->grace], array_column(self::recordsAt($this->requestJson('GET', '/api/tagged-contacts?tags=CAMPAIGN_149'), 'items'), 'id'));
    }

    public function testAPageWhoseContactsWereAllJustErasedGivesWayToTheNextOne(): void
    {
        $erased = array_map(fn (int $rank): string => $this->aContact('Contact', 'N'.$rank, []), range(1, self::PAGE));
        $this->deliverThroughTheOutbox();

        foreach ($erased as $contact) {
            $this->requestJson('DELETE', '/api/contacts/'.$contact);
        }

        $found = $this->requestJson('GET', '/api/tagged-contacts?tags=CAMPAIGN_149');
        $this->assertSame([$this->grace, $this->ada], array_column(self::recordsAt($found, 'items'), 'id'));
        $this->assertSame(self::PAGE + 2, $found['found']);
        $this->assertArrayNotHasKey('next', self::recordAt($found, '_links'));
    }

    #[DataProvider('refusedSelections')]
    public function testASelectionOfTagsThatMakesNoSearchIsRefused(string $tags, string $reason): void
    {
        $problem = $this->requestJson('GET', '/api/tagged-contacts?tags='.$tags);

        $this->assertResponseStatusCodeSame(422);
        $this->assertSame([['tags'], $reason], [$this->violatedFields($problem), $problem['reason']]);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function refusedSelections(): iterable
    {
        yield 'more than five tags' => ['A,B,C,D,E,F', 'invalidTagSelection'];
        yield 'no tag at all' => ['A,%23%21%3F', 'invalidTag'];
    }

    public function testNoTagGivenIsRefused(): void
    {
        $problem = $this->requestJson('GET', '/api/tagged-contacts');

        $this->assertResponseStatusCodeSame(422);
        $this->assertSame(['tags'], $this->violatedFields($problem));
    }

    public function testTheListOfTheContactsLeadsToTheSearchByTagsAndTheTagsProposedNameTheAutomaticOnes(): void
    {
        $this->assertSame(['href' => '/api/tagged-contacts', 'method' => 'GET'], self::valueAt($this->requestJson('GET', '/api/contacts'), '_links', 'searchByTags'));
        $this->assertSame(['#EMAIL', '#PHONE', '#SMS', '#LINKEDIN', '#NEVER_CONTACTED', '#CONTACTED', '#IN_CONVERSATION', '#68', '#COLMAR', '#GRAND_EST'], $this->requestJson('GET', '/api/tags')['automatic'], 'those of a reach, then those of a contact\'s status, then those of where Babbage & Co is, in Colmar');
    }

    /**
     * Tags are no personal data: every prospector searches by them, the contacts read as they may read them, their
     * names in clear (ADR 0129).
     *
     * @param list<Role> $roles
     */
    #[DataProvider('prospectors')]
    public function testEveryProspectorSearchesByTags(string $reference, array $roles, bool $masked): void
    {
        $this->login($this->aMemberOfTheFixtures($reference, ...$roles));

        $found = $this->requestJson('GET', '/api/tagged-contacts?tags=CAMPAIGN_149,EMAIL');

        $this->assertResponseStatusCodeSame(200);
        $this->assertSame(['firstName' => 'Ada', 'lastName' => 'Lovelace'], self::valueAt($found, 'items', 0, 'name'));
        $this->assertSame($masked, self::valueAt($found, 'items', 0, 'masked'));
        $this->assertSame($masked ? 'a***@***' : 'ada@acme.test', self::valueAt($found, 'items', 0, 'contactDetails', 'email'));
    }

    /**
     * @return iterable<string, array{string, list<Role>, bool}>
     */
    public static function prospectors(): iterable
    {
        yield 'a prospector with the right' => ['prospector-with-the-right', [Role::User, Role::Prospector, Role::PersonalData], false];
        yield 'a prospector without the right' => ['prospector-without-the-right', [Role::User, Role::Prospector], true];
        yield 'an administrator' => ['administrator', [Role::User, Role::Prospector, Role::Admin], false];
    }

    /**
     * @param array<string, string> $contactDetails
     */
    private function aContact(string $firstName, string $lastName, array $contactDetails): string
    {
        return self::stringAt($this->requestJson('POST', '/api/contacts', ['name' => ['firstName' => $firstName, 'lastName' => $lastName], 'contactDetails' => $contactDetails, 'organizationIds' => [$this->organization]]), 'id');
    }
}
