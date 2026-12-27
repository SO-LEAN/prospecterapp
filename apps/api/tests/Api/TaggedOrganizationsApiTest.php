<?php

declare(strict_types=1);

namespace Tests\App\Api;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Prospecter\Core\Accounts\Domain\Model\Role;
use Tests\App\Base\ApiTestCase;
use Tests\App\Base\ReadsResources;
use Tests\App\Double\OutsideServices;

/**
 * The organizations carrying every chosen tag, put by hand or set by where they are, newest first and counted, each with
 * where my account stands with it (Prospecting, asking Campaigns which organizations carry the tags).
 */
#[Group('api')]
class TaggedOrganizationsApiTest extends ApiTestCase
{
    use ReadsResources;

    private const string ILLKIRCH = '67218';

    private string $acme;
    private string $globex;

    protected function setUp(): void
    {
        parent::setUp();
        $this->login();
        $this->acme = $this->anOrganizationTheGeocoderPlacesIn('ACME', self::ILLKIRCH);
        $this->globex = $this->anOrganization('Globex');
        $this->tag($this->acme, '#CAMPAIGN_452');
        $this->tag($this->globex, '#CAMPAIGN_452');
    }

    public function testTheOrganizationsCarryingEveryChosenTagAreFoundNewestFirstAndCounted(): void
    {
        $found = $this->requestJson('GET', '/api/tagged-organizations?tags=CAMPAIGN_452');

        $this->assertResponseStatusCodeSame(200);
        $this->assertSame([$this->globex, $this->acme], array_column(self::recordsAt($found, 'items'), 'id'));
        $this->assertSame(2, $found['found']);
        $this->assertSame('ACME', self::valueAt($found, 'items', 1, 'name'));
        $this->assertSame(['latitude' => 48.5297, 'longitude' => 7.7337], self::valueAt($found, 'items', 1, 'location'));
        $this->assertSame(['own' => ['#CAMPAIGN_452'], 'automatic' => ['#STRASBOURG', '#67', '#GRAND_EST']], self::valueAt($found, 'items', 1, 'tags'));
        $this->assertSame(['href' => '/api/organizations/'.$this->acme, 'method' => 'GET'], self::valueAt($found, 'items', 1, '_links', 'self'));
        $this->assertSame(['href' => '/api/tagged-organizations?tags=CAMPAIGN_452', 'method' => 'GET'], self::valueAt($found, '_links', 'self'));
        $this->assertSame(['href' => '/api/organizations', 'method' => 'POST'], self::valueAt($found, '_links', 'startProspecting'));
        $this->assertArrayNotHasKey('next', self::recordAt($found, '_links'));
    }

    public function testAnOrganizationIsFoundByTheTagOfItsProspectingStatus(): void
    {
        $this->requestJson('POST', '/api/organizations/'.$this->acme.'/exchanges', ['exchange' => ['channel' => 'email', 'direction' => 'outbound', 'occurredAt' => '2026-10-01T09:00:00+00:00']]);

        $this->assertSame([$this->acme], array_column(self::recordsAt($this->requestJson('GET', '/api/tagged-organizations?tags=CAMPAIGN_452,CONTACTED'), 'items'), 'id'));
        $this->assertSame([$this->globex], array_column(self::recordsAt($this->requestJson('GET', '/api/tagged-organizations?tags=CAMPAIGN_452,NEVER_CONTACTED'), 'items'), 'id'));
    }

    public function testEachTaggedOrganizationGivesWhereMyAccountStandsWithIt(): void
    {
        $this->requestJson('POST', '/api/organizations/'.$this->acme.'/exchanges', ['exchange' => ['channel' => 'email', 'direction' => 'outbound', 'occurredAt' => '2026-10-01T09:00:00+00:00']]);

        $found = $this->requestJson('GET', '/api/tagged-organizations?tags=CAMPAIGN_452');

        $this->assertSame(['lastExchange' => ['at' => '2026-10-01T09:00:00+00:00', 'channel' => 'email'], 'nextExchange' => null, 'openToDos' => 0, 'nextToDoDueOn' => null, 'prospectingStatus' => 'contacted', 'temperature' => 'none'], self::valueAt($found, 'items', 1, 'followUp'));
        $this->assertSame('neverContacted', self::valueAt($found, 'items', 0, 'followUp', 'prospectingStatus'));
    }

    public function testTheChosenStatusesKeepOnlyTheirTaggedOrganizationsCountedAndTheLinksKeepThem(): void
    {
        $this->requestJson('POST', '/api/organizations/'.$this->acme.'/exchanges', ['exchange' => ['channel' => 'email', 'direction' => 'outbound', 'occurredAt' => '2026-10-01T09:00:00+00:00']]);

        $found = $this->requestJson('GET', '/api/tagged-organizations?tags=CAMPAIGN_452&status=contacted,client');

        $this->assertResponseStatusCodeSame(200);
        $this->assertSame([$this->acme], array_column(self::recordsAt($found, 'items'), 'id'));
        $this->assertSame(1, $found['found']);
        $this->assertSame(['href' => '/api/tagged-organizations?tags=CAMPAIGN_452&status=contacted,client', 'method' => 'GET'], self::valueAt($found, '_links', 'self'));
    }

    public function testTheTaggedOrganizationsComeInTheOrderAskedForAndTheLinksKeepIt(): void
    {
        $this->requestJson('POST', '/api/organizations/'.$this->acme.'/exchanges', ['exchange' => ['channel' => 'email', 'direction' => 'outbound', 'occurredAt' => '2026-10-01T09:00:00+00:00']]);

        $found = $this->requestJson('GET', '/api/tagged-organizations?tags=CAMPAIGN_452&order=lastExchangeDescending');

        $this->assertSame([$this->acme, $this->globex], array_column(self::recordsAt($found, 'items'), 'id'));
        $this->assertSame('/api/tagged-organizations?tags=CAMPAIGN_452&order=lastExchangeDescending', self::stringAt($found, '_links', 'self', 'href'));
    }

    public function testWithoutNextStepKeepsOnlyTheTaggedOrganizationsWithNeitherAnExchangeToComeNorAnOpenToDo(): void
    {
        $this->requestJson('POST', '/api/organizations/'.$this->acme.'/to-dos', ['text' => 'Préparer la proposition', 'dueOn' => '2026-10-18']);

        $found = $this->requestJson('GET', '/api/tagged-organizations?tags=CAMPAIGN_452&withoutNextStep=1');

        $this->assertSame([$this->globex], array_column(self::recordsAt($found, 'items'), 'id'));
        $this->assertSame(1, $found['found']);
        $this->assertSame('/api/tagged-organizations?tags=CAMPAIGN_452&withoutNextStep=1', self::stringAt($found, '_links', 'self', 'href'));
    }

    public function testTheChosenTemperaturesKeepOnlyTheirTaggedOrganizations(): void
    {
        $found = $this->requestJson('GET', '/api/tagged-organizations?tags=CAMPAIGN_452&temperature=cold');

        $this->assertSame([], self::recordsAt($found, 'items'));
        $this->assertSame(0, $found['found']);
        $this->assertSame('/api/tagged-organizations?tags=CAMPAIGN_452&temperature=cold', self::stringAt($found, '_links', 'self', 'href'));
    }

    public function testATagOfWhereTheyAreCountsAsATagPutByHand(): void
    {
        $found = $this->requestJson('GET', '/api/tagged-organizations?tags=CAMPAIGN_452,67');

        $this->assertSame([$this->acme], array_column(self::recordsAt($found, 'items'), 'id'));
        $this->assertSame(1, $found['found']);
    }

    public function testTheNextSliceStartsAfterTheCursor(): void
    {
        $after = $this->requestJson('GET', '/api/tagged-organizations?tags=CAMPAIGN_452&after='.$this->globex);

        $this->assertResponseStatusCodeSame(200);
        $this->assertSame([$this->acme], array_column(self::recordsAt($after, 'items'), 'id'));
        $this->assertSame(2, $after['found']);
    }

    public function testMoreOrganizationsThanASliceLinkTheNextSliceAfterTheLastOne(): void
    {
        foreach (range(1, 19) as $rank) {
            $this->tag($this->anOrganization('Organization '.$rank), '#CAMPAIGN_452');
        }

        $first = $this->requestJson('GET', '/api/tagged-organizations?tags=CAMPAIGN_452');
        $last = self::stringAt($first, 'items', 19, 'id');

        $this->assertCount(20, self::recordsAt($first, 'items'));
        $this->assertSame(['href' => '/api/tagged-organizations?tags=CAMPAIGN_452&after='.$last, 'method' => 'GET'], self::valueAt($first, '_links', 'next'));
        $this->assertSame([$this->acme], array_column(self::recordsAt($this->requestJson('GET', self::stringAt($first, '_links', 'next', 'href')), 'items'), 'id'));
    }

    public function testAnOrganizationNoLongerProspectedIsNoLongerFound(): void
    {
        $this->requestJson('DELETE', '/api/organizations/'.$this->acme);

        $this->assertSame([$this->globex], array_column(self::recordsAt($this->requestJson('GET', '/api/tagged-organizations?tags=CAMPAIGN_452'), 'items'), 'id'));
    }

    public function testAnUnknownStatusOrTemperatureIsRefused(): void
    {
        $problem = $this->requestJson('GET', '/api/tagged-organizations?tags=CAMPAIGN_452&status=contacted,lost&temperature=frozen');

        $this->assertResponseStatusCodeSame(422);
        $this->assertSame(['status', 'temperature'], $this->violatedFields($problem));
        $this->assertSame('Give prospecting statuses among neverContacted, contacted, inConversation and client, separated by commas.', self::stringAt($problem, 'violations', 0, 'title'));
        $this->assertSame('Give temperatures among hot, warm, mild, cool, cold and none, separated by commas.', self::stringAt($problem, 'violations', 1, 'title'));
    }

    #[DataProvider('refusedSelections')]
    public function testASelectionOfTagsThatMakesNoSearchIsRefused(string $tags, string $reason): void
    {
        $problem = $this->requestJson('GET', '/api/tagged-organizations?tags='.$tags);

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
        $problem = $this->requestJson('GET', '/api/tagged-organizations');

        $this->assertResponseStatusCodeSame(422);
        $this->assertSame([['tags'], 'invalidTag'], [$this->violatedFields($problem), $problem['reason']]);
    }

    public function testTheTagsProposedNameTheGeographicOnesApart(): void
    {
        $this->assertSame(['#67', '#68', '#COLMAR', '#GRAND_EST', '#STRASBOURG'], $this->requestJson('GET', '/api/tags')['geographic'], 'those of where ACME and Babbage & Co are, sorted by name');
    }

    public function testTheTagsProposedToSearchTheOrganizationsByAreThoseOfTheStatusesThenTheGeographicOnes(): void
    {
        $this->assertSame(['#NEVER_CONTACTED', '#CONTACTED', '#IN_CONVERSATION', '#CUSTOMER', '#67', '#68', '#COLMAR', '#GRAND_EST', '#STRASBOURG'], $this->requestJson('GET', '/api/tags')['ofOrganizations']);
    }

    /**
     * Tags are no personal data: every prospector searches the organizations by them.
     *
     * @param list<Role> $roles
     */
    #[DataProvider('prospectors')]
    public function testEveryProspectorSearchesByTags(string $reference, array $roles): void
    {
        $this->login($this->aMemberOfTheFixtures($reference, ...$roles));

        $found = $this->requestJson('GET', '/api/tagged-organizations?tags=CAMPAIGN_452');

        $this->assertResponseStatusCodeSame(200);
        $this->assertSame([$this->globex, $this->acme], array_column(self::recordsAt($found, 'items'), 'id'));
    }

    /**
     * @return iterable<string, array{string, list<Role>}>
     */
    public static function prospectors(): iterable
    {
        yield 'a prospector with the right' => ['prospector-with-the-right', [Role::User, Role::Prospector, Role::PersonalData]];
        yield 'a prospector without the right' => ['prospector-without-the-right', [Role::User, Role::Prospector]];
        yield 'an administrator' => ['administrator', [Role::User, Role::Prospector, Role::Admin]];
    }

    public function testAMemberWhoIsNotAProspectorIsForbidden(): void
    {
        $this->login($this->aMemberOfTheFixtures('assistant', Role::User));

        $problem = $this->requestJson('GET', '/api/tagged-organizations?tags=CAMPAIGN_452');

        $this->assertResponseStatusCodeSame(403);
        $this->assertSame('roleNotAllowed', $problem['reason']);
    }

    private function anOrganizationTheGeocoderPlacesIn(string $name, string $municipalityCode): string
    {
        self::service(OutsideServices::class)->geocoderPlaces(7.7337, 48.5297, $municipalityCode);

        return self::stringAt($this->requestJson('POST', '/api/organizations', ['legalIdentity' => ['corporateName' => $name], 'address' => ['street' => '12 rue de la Haye', 'postalCode' => '67400', 'city' => 'Illkirch-Graffenstaden', 'country' => 'FR']]), 'id');
    }

    private function anOrganization(string $name): string
    {
        return self::stringAt($this->requestJson('POST', '/api/organizations', ['legalIdentity' => ['corporateName' => $name]]), 'id');
    }

    private function tag(string $organization, string $tag): void
    {
        $this->requestJson('POST', '/api/organizations/'.$organization.'/tags', ['tags' => [$tag]]);
    }
}
