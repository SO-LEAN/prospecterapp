<?php

declare(strict_types=1);

namespace Tests\App\Api;

use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Clock\MockClock;
use Tests\App\Base\ApiTestCase;
use Tests\App\Base\ReadsResources;

/**
 * An opportunity opened, read, moved, revised, closed and erased through the API, and the lists of an organization's
 * and a contact's opportunities (ADR 0263).
 */
class OpportunitiesApiTest extends ApiTestCase
{
    use ReadsResources;

    protected function setUp(): void
    {
        parent::setUp();
        $this->login();
    }

    public function testAnOpportunityIsOpenedWithAnOrganizationThenRead(): void
    {
        $safran = $this->anOrganization('Safran SA');
        $nicolas = $this->aContactOf($safran, 'Nicolas', 'Bonnet');

        $opened = $this->requestJson('POST', '/api/opportunities', ['name' => 'Audit SI 2027', 'organizationId' => $safran, 'interlocutorId' => $nicolas, 'dailyRate' => 65000, 'startsOn' => '2027-01-04', 'days' => 60]);

        $this->assertResponseStatusCodeSame(201);
        $id = self::stringAt($opened, 'id');
        $this->assertResponseHeaderSame('Location', '/api/opportunities/'.$id);
        $this->assertSame(
            ['Audit SI 2027', ['id' => $safran, 'name' => 'Safran SA'], null, ['id' => $nicolas, 'name' => ['firstName' => 'Nicolas', 'lastName' => 'Bonnet']], 'discovery', 65000, '2027-01-04', 60, 3900000, null],
            [$opened['name'], $opened['organization'], $opened['endClient'], $opened['interlocutor'], $opened['stage'], $opened['dailyRate'], $opened['startsOn'], $opened['days'], $opened['estimatedAmount'], $opened['outcome']],
        );
        $this->assertSame(['discovery'], array_column(self::recordsAt($opened, 'timeline'), 'stage'));
        $this->assertSame(['href' => '/api/opportunities/'.$id.'/stage', 'method' => 'PATCH'], self::valueAt($opened, '_links', 'move'));
        $this->assertSame(['href' => '/api/organizations/'.$safran, 'method' => 'GET'], self::valueAt($opened, '_links', 'organization'));
        $this->assertSame($opened, $this->requestJson('GET', '/api/opportunities/'.$id));
    }

    public function testAnOpportunityIsMovedThenLostAndLeavesThePipelineButNotItsOrganization(): void
    {
        $safran = $this->anOrganization('Safran SA');
        $id = $this->anOpportunityWith($safran, 'Audit SI 2027');

        $moved = $this->requestJson('PATCH', '/api/opportunities/'.$id.'/stage', ['stage' => 'proposal']);

        $this->assertResponseStatusCodeSame(200);
        $this->assertSame('proposal', $moved['stage']);
        $this->assertSame(['Audit SI 2027'], array_column(self::recordsAt($this->stageOfThePipeline('proposal'), 'opportunities'), 'name'));

        $lost = $this->requestJson('POST', '/api/opportunities/'.$id.'/lost', ['reason' => 'timing', 'comment' => 'Budget reporté']);

        $this->assertResponseStatusCodeSame(200);
        $this->assertSame(['lost', 'timing', 'Budget reporté'], [$lost['outcome'], $lost['lossReason'], $lost['lossComment']]);
        $this->assertArrayNotHasKey('move', self::arrayAt($lost, '_links'));
        $this->assertSame([], self::recordsAt($this->stageOfThePipeline('proposal'), 'opportunities'));
        $this->assertSame(['Audit SI 2027'], array_column(array_column(self::recordsAt($this->requestJson('GET', '/api/organizations/'.$safran.'/opportunities'), 'items'), 'opportunity'), 'name'));
    }

    public function testAnOpportunityIsWon(): void
    {
        $id = $this->anOpportunityWith($this->anOrganization('Safran SA'), 'Audit SI 2027');

        $won = $this->requestJson('POST', '/api/opportunities/'.$id.'/won');

        $this->assertResponseStatusCodeSame(200);
        $this->assertSame(['won', '2026-10-15T09:00:00+00:00'], [$won['outcome'], $won['closedAt']]);
        $this->assertSame(['self', 'organization', 'revise', 'erase'], array_keys(self::recordAt($won, '_links')));
    }

    public function testAnOpportunityGivesTheMomentItEnteredEachStageAndWasClosed(): void
    {
        $this->keepTheKernel();
        $id = $this->anOpportunityWith($this->anOrganization('Safran SA'), 'Audit SI 2027');
        $this->theClockMoves('+2 days');
        $this->requestJson('PATCH', '/api/opportunities/'.$id.'/stage', ['stage' => 'proposal']);
        $this->theClockMoves('+1 day');

        $lost = $this->requestJson('POST', '/api/opportunities/'.$id.'/lost', ['reason' => 'price']);

        $this->assertSame([
            ['stage' => 'discovery', 'enteredAt' => '2026-10-15T09:00:00+00:00'],
            ['stage' => 'proposal', 'enteredAt' => '2026-10-17T09:00:00+00:00'],
        ], $lost['timeline']);
        $this->assertSame(['2026-10-18T09:00:00+00:00', '2026-10-15T09:00:00+00:00', '2026-10-18T09:00:00+00:00'], [$lost['closedAt'], $lost['createdAt'], $lost['modifiedAt']]);
    }

    public function testAStageGoesOnAfterItsTwentyLastEnteredOnTheReadersClock(): void
    {
        $this->keepTheKernel();
        $safran = $this->anOrganization('Safran SA');
        foreach (range(1, 21) as $number) {
            $this->anOpportunityWith($safran, 'Mission '.$number);
        }
        $this->theClockMoves('+2 hours');

        $discovery = $this->stageOfThePipeline('discovery', 'Pacific/Kiritimati');
        $after = self::stringAt($discovery, 'opportunities', 19, 'id');

        $this->assertSame([21, 20], [$discovery['count'], \count(self::recordsAt($discovery, 'opportunities'))]);
        $this->assertSame(['href' => '/api/pipeline?after='.$after.'&timeZone=Pacific/Kiritimati', 'method' => 'GET'], self::valueAt($discovery, '_links', 'next'));

        $next = $this->requestJson('GET', self::stringAt($discovery, '_links', 'next', 'href'));
        $rest = self::recordsAt(self::recordsAt($next, 'stages')[0], 'opportunities');

        $this->assertSame([1], array_column($rest, 'daysInStage'));
    }

    /**
     * @return iterable<string, array{string, string, array<string, mixed>, string}>
     */
    public static function refusedRequests(): iterable
    {
        yield 'an unknown time zone' => ['GET', '/api/pipeline?timeZone=Mars/Olympus', [], 'timeZone'];
        yield 'a stage that goes on after no id' => ['GET', '/api/pipeline?after=not-an-id', [], 'after'];
        yield 'sleeping opportunities on an unknown time zone' => ['GET', '/api/me/sleeping-opportunities?timeZone=Mars/Olympus', [], 'timeZone'];
        yield 'opportunities asleep after no day' => ['GET', '/api/me/sleeping-opportunities?asleepAfterDays=0', [], 'asleepAfterDays'];
        yield 'a history of an unknown outcome' => ['GET', '/api/opportunities/closed?outcome=open', [], 'outcome'];
        yield 'a history from no day' => ['GET', '/api/opportunities/closed?from=2026-02-30', [], 'from'];
        yield 'a history to no day' => ['GET', '/api/opportunities/closed?to=yesterday', [], 'to'];
        yield 'a history on an unknown time zone' => ['GET', '/api/opportunities/closed?timeZone=Mars/Olympus', [], 'timeZone'];
        yield 'a history that goes on after no id' => ['GET', '/api/opportunities/closed?after=not-an-id', [], 'after'];
        yield 'an organization that is no id' => ['POST', '/api/opportunities', ['name' => 'Audit SI 2027', 'organizationId' => 'not-an-id'], 'organizationId'];
        yield 'a start that is no day' => ['POST', '/api/opportunities', ['name' => 'Audit SI 2027', 'organizationId' => '01a265ec-3f12-76bc-8da4-2688a959c02d', 'startsOn' => '2027-02-30'], 'startsOn'];
    }

    /**
     * @param array<string, mixed> $body
     */
    #[DataProvider('refusedRequests')]
    public function testAMalformedRequestIsRefused(string $method, string $path, array $body, string $field): void
    {
        $refused = $this->requestJson($method, $path, $body);

        $this->assertResponseStatusCodeSame(422);
        $this->assertSame([$field], $this->violatedFields($refused));
    }

    public function testALossCommentOfMoreThanFiveHundredCharactersIsRefused(): void
    {
        $id = $this->anOpportunityWith($this->anOrganization('Safran SA'), 'Audit SI 2027');

        $refused = $this->requestJson('POST', '/api/opportunities/'.$id.'/lost', ['reason' => 'price', 'comment' => str_repeat('a', 501)]);

        $this->assertResponseStatusCodeSame(422);
        $this->assertSame(['comment'], $this->violatedFields($refused));
    }

    public function testAnOpportunityIsRevised(): void
    {
        $id = $this->anOpportunityWith($this->anOrganization('Safran SA'), 'Audit SI 2027');

        $revised = $this->requestJson('PATCH', '/api/opportunities/'.$id, ['name' => 'Audit SI 2028', 'dailyRate' => 70000, 'days' => 10]);

        $this->assertResponseStatusCodeSame(200);
        $this->assertSame(['Audit SI 2028', 70000, 10, 700000], [$revised['name'], $revised['dailyRate'], $revised['days'], $revised['estimatedAmount']]);
    }

    public function testNotesOfFiveThousandCharactersAreKept(): void
    {
        $id = $this->anOpportunityWith($this->anOrganization('Safran SA'), 'Audit SI 2027');

        $revised = $this->requestJson('PATCH', '/api/opportunities/'.$id, ['name' => 'Audit SI 2027', 'notes' => str_repeat('a', 5000)]);

        $this->assertResponseStatusCodeSame(200);
        $this->assertSame(str_repeat('a', 5000), $revised['notes']);
    }

    public function testNotesOfMoreThanFiveThousandCharactersAreRefused(): void
    {
        $id = $this->anOpportunityWith($this->anOrganization('Safran SA'), 'Audit SI 2027');

        $refused = $this->requestJson('PATCH', '/api/opportunities/'.$id, ['name' => 'Audit SI 2027', 'notes' => str_repeat('a', 5001)]);

        $this->assertResponseStatusCodeSame(422);
        $this->assertSame(['notes'], $this->violatedFields($refused));
    }

    public function testAnOpportunitysNotesAreRevisedThenRead(): void
    {
        $id = $this->anOpportunityWith($this->anOrganization('Safran SA'), 'Audit SI 2027');

        $revised = $this->requestJson('PATCH', '/api/opportunities/'.$id, ['name' => 'Audit SI 2027', 'notes' => 'Chez ACME, appel d\'offres en mars']);

        $this->assertResponseStatusCodeSame(200);
        $this->assertSame(['Chez ACME, appel d\'offres en mars', 'Chez ACME, appel d\'offres en mars'], [$revised['notes'], $this->requestJson('GET', '/api/opportunities/'.$id)['notes']]);
    }

    public function testAnErasedOpportunityIsGone(): void
    {
        $id = $this->anOpportunityWith($this->anOrganization('Safran SA'), 'Audit SI 2027');

        $this->requestJson('DELETE', '/api/opportunities/'.$id);

        $this->assertResponseStatusCodeSame(204);
        $this->requestJson('GET', '/api/opportunities/'.$id);
        $this->assertResponseStatusCodeSame(404);
    }

    public function testAnOpportunityOfAnotherAccountIsUnknown(): void
    {
        $id = $this->anOpportunityWith($this->anOrganization('Safran SA'), 'Audit SI 2027');
        $this->login($this->aMemberOfAnotherAccount('the other prospector'));

        $problem = $this->requestJson('GET', '/api/opportunities/'.$id);

        $this->assertResponseStatusCodeSame(404);
        $this->assertSame('unknownOpportunity', $problem['reason'] ?? null);
    }

    public function testAnOrganizationListsThoseItIsTheEndClientOfThroughTheOrganizationDealtWith(): void
    {
        $safran = $this->anOrganization('Safran SA');
        $alten = $this->anOrganization('Alten');
        $this->requestJson('POST', '/api/opportunities', ['name' => 'Mission PLM', 'organizationId' => $alten, 'endClientId' => $safran]);

        $list = $this->requestJson('GET', '/api/organizations/'.$safran.'/opportunities');

        $this->assertResponseStatusCodeSame(200);
        $this->assertSame([['id' => $alten, 'name' => 'Alten']], array_column(self::recordsAt($list, 'items'), 'via'));
        $this->assertSame(['href' => '/api/opportunities', 'method' => 'POST'], self::valueAt($list, '_links', 'openOpportunity'));
    }

    public function testAContactListsThoseNamingItAsInterlocutor(): void
    {
        $safran = $this->anOrganization('Safran SA');
        $nicolas = $this->aContactOf($safran, 'Nicolas', 'Bonnet');
        $this->requestJson('POST', '/api/opportunities', ['name' => 'Audit SI 2027', 'organizationId' => $safran, 'interlocutorId' => $nicolas]);
        $this->anOpportunityWith($safran, 'TMA 2027');

        $list = $this->requestJson('GET', '/api/contacts/'.$nicolas.'/opportunities');

        $this->assertResponseStatusCodeSame(200);
        $this->assertSame(['Audit SI 2027'], array_column(array_column(self::recordsAt($list, 'items'), 'opportunity'), 'name'));
    }

    public function testTheOpportunitiesOfAnotherAccountsContactAreUnknown(): void
    {
        $nicolas = $this->aContactOf($this->anOrganization('Safran SA'), 'Nicolas', 'Bonnet');
        $this->login($this->aMemberOfAnotherAccount('the other prospector'));

        $problem = $this->requestJson('GET', '/api/contacts/'.$nicolas.'/opportunities');

        $this->assertResponseStatusCodeSame(404);
        $this->assertSame('unknownContact', $problem['reason'] ?? null);
    }

    public function testStoppingProspectingAnOrganizationLosesItsOpenOpportunities(): void
    {
        $safran = $this->anOrganization('Safran SA');
        $id = $this->anOpportunityWith($safran, 'Audit SI 2027');

        $this->requestJson('DELETE', '/api/organizations/'.$safran);

        $this->assertSame(['lost', 'projectAbandoned'], [$this->requestJson('GET', '/api/opportunities/'.$id)['outcome'], $this->requestJson('GET', '/api/opportunities/'.$id)['lossReason']]);
    }

    public function testAnOpportunityNamesItsOrganizationsAsProspectingNamesThemNow(): void
    {
        $safran = $this->anOrganization('Safran SA');
        $alten = $this->anOrganization('Alten');
        $id = self::stringAt($this->requestJson('POST', '/api/opportunities', ['name' => 'Mission PLM', 'organizationId' => $alten, 'endClientId' => $safran]), 'id');

        $this->requestJson('PATCH', '/api/organizations/'.$alten.'/legal-identity', ['corporateName' => 'Alten Group', 'form' => null, 'type' => null]);

        $opportunity = $this->requestJson('GET', '/api/opportunities/'.$id);
        $this->assertSame([['id' => $alten, 'name' => 'Alten Group'], ['id' => $safran, 'name' => 'Safran SA']], [$opportunity['organization'], $opportunity['endClient']]);
        $this->assertSame([['id' => $alten, 'name' => 'Alten Group']], array_column(self::recordsAt($this->requestJson('GET', '/api/organizations/'.$safran.'/opportunities'), 'items'), 'via'));
    }

    public function testAnOrganizationNoLongerProspectedHasNoName(): void
    {
        $safran = $this->anOrganization('Safran SA');
        $alten = $this->anOrganization('Alten');
        $id = self::stringAt($this->requestJson('POST', '/api/opportunities', ['name' => 'Mission PLM', 'organizationId' => $alten, 'endClientId' => $safran]), 'id');

        $this->requestJson('DELETE', '/api/organizations/'.$safran);

        $this->assertSame(['id' => $safran, 'name' => null], $this->requestJson('GET', '/api/opportunities/'.$id)['endClient']);
    }

    public function testForgettingAContactLeavesItsOpportunitiesWithoutInterlocutor(): void
    {
        $safran = $this->anOrganization('Safran SA');
        $nicolas = $this->aContactOf($safran, 'Nicolas', 'Bonnet');
        $id = self::stringAt($this->requestJson('POST', '/api/opportunities', ['name' => 'Audit SI 2027', 'organizationId' => $safran, 'interlocutorId' => $nicolas]), 'id');

        $this->requestJson('DELETE', '/api/contacts/'.$nicolas);

        $this->assertResponseStatusCodeSame(204);
        $this->assertNull($this->requestJson('GET', '/api/opportunities/'.$id)['interlocutor']);
    }

    public function testThePipelineCountsAndSumsEachStage(): void
    {
        $safran = $this->anOrganization('Safran SA');
        $this->requestJson('POST', '/api/opportunities', ['name' => 'Audit SI 2027', 'organizationId' => $safran, 'dailyRate' => 65000, 'days' => 60]);
        $this->requestJson('POST', '/api/opportunities', ['name' => 'TMA 2027', 'organizationId' => $safran, 'dailyRate' => 50000, 'days' => 100]);

        $pipeline = $this->requestJson('GET', '/api/pipeline?timeZone=Europe/Paris');

        $this->assertResponseStatusCodeSame(200);
        $this->assertSame(['discovery', 'qualification', 'proposal', 'clientInterviews', 'negotiation'], array_column(self::recordsAt($pipeline, 'stages'), 'stage'));
        $discovery = $this->stageOfThePipeline('discovery');
        $this->assertSame([2, 8900000], [$discovery['count'], $discovery['estimatedAmount']]);
        $this->assertSame(0, self::valueAt($discovery, 'opportunities', 0, 'daysInStage'));
        $this->assertSame(['id' => $safran, 'name' => 'Safran SA'], self::valueAt($discovery, 'opportunities', 0, 'organization'));
    }

    public function testAnOpportunityOfThePipelineShowsItsDealAndItsInterlocutor(): void
    {
        $safran = $this->anOrganization('Safran SA');
        $nicolas = $this->aContactOf($safran, 'Nicolas', 'Bonnet');
        $id = self::stringAt($this->requestJson('POST', '/api/opportunities', ['name' => 'Audit SI 2027', 'organizationId' => $safran, 'interlocutorId' => $nicolas, 'dailyRate' => 65000, 'days' => 60]), 'id');

        $shown = self::valueAt($this->stageOfThePipeline('discovery'), 'opportunities', 0);
        self::assertIsArray($shown);
        unset($shown['_links']);

        $this->assertSame([
            'id' => $id,
            'name' => 'Audit SI 2027',
            'organization' => ['id' => $safran, 'name' => 'Safran SA'],
            'interlocutor' => ['id' => $nicolas, 'name' => ['firstName' => 'Nicolas', 'lastName' => 'Bonnet']],
            'dailyRate' => 65000,
            'estimatedAmount' => 3900000,
            'daysInStage' => 0,
            'daysAsleep' => null,
        ], $shown);
    }

    public function testAnOpportunityOfThePipelineSaysHowLongItSleeps(): void
    {
        $this->keepTheKernel();
        $this->anOpportunityWith($this->anOrganization('Safran SA'), 'Audit SI 2027');
        $this->theClockMoves('+21 days');

        $this->assertSame(21, self::valueAt($this->stageOfThePipeline('discovery'), 'opportunities', 0, 'daysAsleep'));
    }

    public function testTheSleepingOpportunitiesAreListedWithTheirOrganizationAndLink(): void
    {
        $this->keepTheKernel();
        $safran = $this->anOrganization('Safran SA');
        $id = $this->anOpportunityWith($safran, 'Audit SI 2027');
        $this->theClockMoves('+21 days');

        $sleeping = $this->requestJson('GET', '/api/me/sleeping-opportunities?timeZone=Europe/Paris');

        $this->assertResponseStatusCodeSame(200);
        $this->assertSame(14, $sleeping['asleepAfterDays']);
        $this->assertSame([
            'id' => $id,
            'name' => 'Audit SI 2027',
            'organization' => ['id' => $safran, 'name' => 'Safran SA'],
            'stage' => 'discovery',
            'daysAsleep' => 21,
            '_links' => ['self' => ['href' => '/api/opportunities/'.$id, 'method' => 'GET']],
        ], self::sleepingOne($sleeping, $id));
        $this->assertSame(['href' => '/api/me/sleeping-opportunities?timeZone=Europe/Paris', 'method' => 'GET'], self::valueAt($sleeping, '_links', 'self'));
    }

    public function testTheSleepingOpportunitiesAreReadAtTheMomentAsked(): void
    {
        $id = $this->anOpportunityWith($this->anOrganization('Safran SA'), 'Audit SI 2027');

        $sleeping = $this->requestJson('GET', '/api/me/sleeping-opportunities?'.http_build_query(['at' => '2026-11-15T09:00:00+00:00']));

        $this->assertSame(31, self::valueAt(self::sleepingOne($sleeping, $id) ?? [], 'daysAsleep'));
        $this->assertSame(['href' => '/api/me/sleeping-opportunities?at=2026-11-15T09:00:00%2B00:00', 'method' => 'GET'], self::valueAt($sleeping, '_links', 'self'));
    }

    public function testAnOpportunitySleepsOnlyAfterTheDaysAsked(): void
    {
        $id = $this->anOpportunityWith($this->anOrganization('Safran SA'), 'Audit SI 2027');

        $awake = $this->requestJson('GET', '/api/me/sleeping-opportunities?'.http_build_query(['at' => '2026-11-10T09:00:00+00:00', 'asleepAfterDays' => 30]));

        $this->assertNull(self::sleepingOne($awake, $id));
        $this->assertSame(30, $awake['asleepAfterDays']);
        $this->assertSame(['href' => '/api/me/sleeping-opportunities?at=2026-11-10T09:00:00%2B00:00&asleepAfterDays=30', 'method' => 'GET'], self::valueAt($awake, '_links', 'self'));
    }

    public function testAnOpportunityOfThePipelineLinksItsMoveAndItsClosing(): void
    {
        $id = $this->anOpportunityWith($this->anOrganization('Safran SA'), 'Audit SI 2027');

        $this->assertSame([
            'self' => ['href' => '/api/opportunities/'.$id, 'method' => 'GET'],
            'move' => ['href' => '/api/opportunities/'.$id.'/stage', 'method' => 'PATCH'],
            'win' => ['href' => '/api/opportunities/'.$id.'/won', 'method' => 'POST'],
            'lose' => ['href' => '/api/opportunities/'.$id.'/lost', 'method' => 'POST'],
        ], self::valueAt($this->stageOfThePipeline('discovery'), 'opportunities', 0, '_links'));
    }

    public function testAnOrganizationAndAContactLinkTheirOpportunitiesAndOfferToOpenOne(): void
    {
        $safran = $this->anOrganization('Safran SA');
        $nicolas = $this->aContactOf($safran, 'Nicolas', 'Bonnet');
        $open = ['href' => '/api/opportunities', 'method' => 'POST'];

        $organization = $this->requestJson('GET', '/api/organizations/'.$safran);
        $contact = $this->requestJson('GET', '/api/contacts/'.$nicolas);

        $this->assertSame([['href' => '/api/organizations/'.$safran.'/opportunities', 'method' => 'GET'], $open], [self::valueAt($organization, '_links', 'opportunities'), self::valueAt($organization, '_links', 'openOpportunity')]);
        $this->assertSame([['href' => '/api/contacts/'.$nicolas.'/opportunities', 'method' => 'GET'], $open], [self::valueAt($contact, '_links', 'opportunities'), self::valueAt($contact, '_links', 'openOpportunity')]);
    }

    public function testAnExchangeWithAnOrganizationOffersToOpenAnOpportunityFromIt(): void
    {
        $safran = $this->anOrganization('Safran SA');
        $timeline = $this->requestJson('POST', '/api/organizations/'.$safran.'/exchanges', ['exchange' => ['channel' => 'call', 'direction' => 'inbound', 'occurredAt' => '2026-10-14T16:00:00+00:00']]);
        $exchange = self::stringAt($timeline, 'items', 0, 'exchange', 'id');

        $this->assertSame(['href' => '/api/opportunities', 'method' => 'POST'], self::valueAt($this->requestJson('GET', '/api/exchanges/'.$exchange), '_links', 'openOpportunity'));

        $opened = $this->requestJson('POST', '/api/opportunities', ['name' => 'Audit SI 2027', 'exchangeId' => $exchange]);

        $this->assertResponseStatusCodeSame(201);
        $this->assertSame([$safran, $exchange, ['href' => '/api/exchanges/'.$exchange, 'method' => 'GET']], [self::valueAt($opened, 'organization', 'id'), $opened['openedFrom'], self::valueAt($opened, '_links', 'openedFrom')]);
    }

    public function testTheHistoryListsTheClosedOnesTheLastClosedFirst(): void
    {
        $this->keepTheKernel();
        $safran = $this->anOrganization('Safran SA');
        $nicolas = $this->aContactOf($safran, 'Nicolas', 'Bonnet');
        $won = self::stringAt($this->requestJson('POST', '/api/opportunities', ['name' => 'Audit SI 2027', 'organizationId' => $safran, 'dailyRate' => 65000]), 'id');
        $lost = self::stringAt($this->requestJson('POST', '/api/opportunities', ['name' => 'Refonte e-commerce', 'organizationId' => $safran, 'interlocutorId' => $nicolas]), 'id');
        $this->anOpportunityWith($safran, 'TMA 2027');
        $this->requestJson('POST', '/api/opportunities/'.$won.'/won');
        $this->theClockMoves('+1 day');
        $this->requestJson('POST', '/api/opportunities/'.$lost.'/lost', ['reason' => 'price', 'comment' => 'Trop cher']);

        $history = $this->requestJson('GET', '/api/opportunities/closed');

        $this->assertResponseStatusCodeSame(200);
        $items = self::recordsAt($history, 'items');
        $this->assertSame(['Refonte e-commerce', 'Audit SI 2027'], array_column($items, 'name'));
        $this->assertSame(
            [['id' => $safran, 'name' => 'Safran SA'], ['id' => $nicolas, 'name' => ['firstName' => 'Nicolas', 'lastName' => 'Bonnet']], null, 'lost', 'price', 'Trop cher', '2026-10-16T09:00:00+00:00'],
            [$items[0]['organization'], $items[0]['interlocutor'], $items[0]['dailyRate'], $items[0]['outcome'], $items[0]['lossReason'], $items[0]['lossComment'], $items[0]['closedAt']],
        );
        $this->assertSame([65000, 'won', null, '2026-10-15T09:00:00+00:00'], [$items[1]['dailyRate'], $items[1]['outcome'], $items[1]['lossReason'], $items[1]['closedAt']]);
        $this->assertSame(['self' => ['href' => '/api/opportunities/closed', 'method' => 'GET']], self::recordAt($history, '_links'));
    }

    public function testTheHistoryKeepsAnOutcomeAndThePeriodsDaysOnTheReadersClock(): void
    {
        $this->keepTheKernel();
        $safran = $this->anOrganization('Safran SA');
        $won = $this->anOpportunityWith($safran, 'Audit SI 2027');
        $lost = $this->anOpportunityWith($safran, 'Refonte e-commerce');
        $alsoLost = $this->anOpportunityWith($safran, 'TMA 2027');
        $this->requestJson('POST', '/api/opportunities/'.$won.'/won');
        $this->requestJson('POST', '/api/opportunities/'.$alsoLost.'/lost', ['reason' => 'timing']);
        $this->theClockMoves('+2 hours');
        $this->requestJson('POST', '/api/opportunities/'.$lost.'/lost', ['reason' => 'price']);

        $this->assertSame(['TMA 2027'], array_column(self::recordsAt($this->requestJson('GET', '/api/opportunities/closed?outcome=lost&from=2026-10-15&to=2026-10-15&timeZone=Pacific/Kiritimati'), 'items'), 'name'));
        $this->assertSame(['Refonte e-commerce'], array_column(self::recordsAt($this->requestJson('GET', '/api/opportunities/closed?outcome=lost&from=2026-10-16&timeZone=Pacific/Kiritimati'), 'items'), 'name'));
        $this->assertSame(['Audit SI 2027'], array_column(self::recordsAt($this->requestJson('GET', '/api/opportunities/closed?outcome=won'), 'items'), 'name'));
    }

    public function testTheHistoryGoesOnAfterItsTwentyLastClosedWithTheSameFilters(): void
    {
        $this->keepTheKernel();
        $safran = $this->anOrganization('Safran SA');
        foreach (range(1, 21) as $number) {
            $this->requestJson('POST', '/api/opportunities/'.$this->anOpportunityWith($safran, 'Mission '.$number).'/lost', ['reason' => 'price']);
            $this->theClockMoves('+1 minute');
        }

        $history = $this->requestJson('GET', '/api/opportunities/closed?outcome=lost&from=2026-10-01&to=2026-10-31&timeZone=Europe/Paris');
        $after = self::stringAt($history, 'items', 19, 'id');

        $next = '/api/opportunities/closed?after='.$after.'&from=2026-10-01&outcome=lost&timeZone=Europe/Paris&to=2026-10-31';
        $rest = $this->requestJson('GET', $next);

        $this->assertCount(20, self::recordsAt($history, 'items'));
        $this->assertSame(['href' => '/api/opportunities/closed?from=2026-10-01&outcome=lost&timeZone=Europe/Paris&to=2026-10-31', 'method' => 'GET'], self::valueAt($history, '_links', 'self'));
        $this->assertSame(['href' => $next, 'method' => 'GET'], self::valueAt($history, '_links', 'next'));
        $this->assertSame(['Mission 1'], array_column(self::recordsAt($rest, 'items'), 'name'));
        $this->assertSame(['self' => ['href' => $next, 'method' => 'GET']], self::recordAt($rest, '_links'));
    }

    public function testTheHistoryKeepsTheOnesOfAnOrganizationNoLongerProspectedWithoutItsName(): void
    {
        $kiabi = $this->anOrganization('Kiabi SAS');
        $this->requestJson('POST', '/api/opportunities/'.$this->anOpportunityWith($kiabi, 'Refonte e-commerce').'/lost', ['reason' => 'price']);

        $this->requestJson('DELETE', '/api/organizations/'.$kiabi);

        $this->assertSame([['id' => $kiabi, 'name' => null]], array_column(self::recordsAt($this->requestJson('GET', '/api/opportunities/closed'), 'items'), 'organization'));
    }

    private function anOpportunityWith(string $organization, string $name): string
    {
        return self::stringAt($this->requestJson('POST', '/api/opportunities', ['name' => $name, 'organizationId' => $organization]), 'id');
    }

    /**
     * @return array<string, mixed>
     */
    private function stageOfThePipeline(string $stage, string $timeZone = 'UTC'): array
    {
        return array_find(self::recordsAt($this->requestJson('GET', '/api/pipeline?timeZone='.$timeZone), 'stages'), static fn (array $shown): bool => $shown['stage'] === $stage) ?? throw new \LogicException(sprintf('No stage %s', $stage));
    }

    private function theClockMoves(string $by): void
    {
        $clock = $this->client->getContainer()->get('clock');
        self::assertInstanceOf(MockClock::class, $clock);
        $clock->modify($by);
    }

    /**
     * @param array<string, mixed> $sleeping
     *
     * @return array<string, mixed>|null
     */
    private static function sleepingOne(array $sleeping, string $id): ?array
    {
        return array_find(self::recordsAt($sleeping, 'items'), static fn (array $opportunity): bool => $opportunity['id'] === $id);
    }

    private function anOrganization(string $name): string
    {
        return self::stringAt($this->requestJson('POST', '/api/organizations', ['legalIdentity' => ['corporateName' => $name]]), 'id');
    }

    private function aContactOf(string $organization, string $firstName, string $lastName): string
    {
        return self::stringAt($this->requestJson('POST', '/api/contacts', ['name' => ['firstName' => $firstName, 'lastName' => $lastName], 'organizationIds' => [$organization]]), 'id');
    }
}
