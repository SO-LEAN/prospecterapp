<?php

declare(strict_types=1);

namespace Tests\App\Api;

use App\Shared\Typed;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Prospecter\Core\Accounts\Domain\Model\Role;
use Tests\App\Base\ApiTestCase;
use Tests\App\Base\ReadsResources;

/**
 * Each organization of the list gives where the account stands with it, and the list comes in the order asked for.
 * The tests' clock reads 2026-10-15 09:00.
 */
#[Group('api')]
class OrganizationFollowUpApiTest extends ApiTestCase
{
    use ReadsResources;

    protected function setUp(): void
    {
        parent::setUp();
        $this->login();
    }

    public function testEachOrganizationGivesItsLastAndNextExchangesItsOpenToDosAndItsContacts(): void
    {
        $acme = $this->anOrganization('ACME');
        $this->requestJson('POST', '/api/contacts', ['name' => ['firstName' => 'Ada', 'lastName' => 'Lovelace'], 'organizationIds' => [$acme]]);
        $this->noteACall($acme, '2026-10-10T09:00:00+00:00');
        $this->requestJson('POST', '/api/organizations/'.$acme.'/upcoming-exchanges', ['exchange' => ['channel' => 'videoCall', 'occurredAt' => '2026-10-20T14:00:00+00:00', 'durationInMinutes' => 30]]);
        $this->requestJson('POST', '/api/organizations/'.$acme.'/to-dos', ['text' => 'Préparer la proposition', 'dueOn' => '2026-10-18']);

        $found = self::recordAt($this->requestJson('GET', '/api/organizations?q=acme'), 'items', 0);

        $this->assertSame(1, $found['contacts']);
        $this->assertSame([
            'lastExchange' => ['at' => '2026-10-10T09:00:00+00:00', 'channel' => 'call'],
            'nextExchange' => ['at' => '2026-10-20T14:00:00+00:00', 'channel' => 'videoCall'],
            'openToDos' => 1,
            'nextToDoDueOn' => '2026-10-18',
            'prospectingStatus' => 'inConversation',
            'temperature' => 'warm',
        ], $found['followUp']);
    }

    public function testAnOrganizationWithoutAnExchangeOrAToDoGivesAnEmptyFollowUp(): void
    {
        $this->anOrganization('ACME');

        $this->assertSame(['lastExchange' => null, 'nextExchange' => null, 'openToDos' => 0, 'nextToDoDueOn' => null, 'prospectingStatus' => 'neverContacted', 'temperature' => 'none'], self::valueAt($this->requestJson('GET', '/api/organizations?q=acme'), 'items', 0, 'followUp'));
    }

    public function testACallHeldPutsTheOrganizationInConversation(): void
    {
        $this->noteACall($this->anOrganization('ACME'), '2026-10-10T09:00:00+00:00');

        $this->assertSame('inConversation', self::valueAt($this->requestJson('GET', '/api/organizations?q=acme'), 'items', 0, 'followUp', 'prospectingStatus'));
    }

    public function testTheSheetGivesTheProspectingStatus(): void
    {
        $acme = $this->anOrganization('ACME');
        $this->noteACall($acme, '2026-10-10T09:00:00+00:00');

        $this->assertSame('inConversation', self::valueAt($this->requestJson('GET', '/api/organizations/'.$acme), 'prospectingStatus'));
    }

    public function testTheStatusKeepsTheOrganizationsWithOneOfTheStatusesAndItsLinksKeepIt(): void
    {
        $never = $this->anOrganization('Jamais');
        $spoken = $this->anOrganization('En conversation');
        $this->noteACall($spoken, '2026-10-10T09:00:00+00:00');

        $listed = $this->requestJson('GET', '/api/organizations?status=neverContacted,client');
        $ids = array_column(self::recordsAt($listed, 'items'), 'id');

        $this->assertContains($never, $ids);
        $this->assertNotContains($spoken, $ids);
        $this->assertSame('/api/organizations?status=neverContacted,client', self::stringAt($listed, '_links', 'self', 'href'));
    }

    public function testAnUnknownStatusIsRefused(): void
    {
        $problem = $this->requestJson('GET', '/api/organizations?status=contacted,lost');

        $this->assertResponseStatusCodeSame(422);
        $this->assertSame(['status'], $this->violatedFields($problem));
        $this->assertSame('Give prospecting statuses among neverContacted, contacted, inConversation and client, separated by commas.', self::stringAt($problem, 'violations', 0, 'title'));
    }

    public function testTheSheetGivesTheTemperature(): void
    {
        $acme = $this->anOrganization('ACME');
        $this->noteACall($acme, '2026-08-10T09:00:00+00:00');

        $this->assertSame('cool', self::valueAt($this->requestJson('GET', '/api/organizations/'.$acme), 'temperature'));
    }

    public function testTheTemperatureKeepsTheOrganizationsWithOneOfTheTemperaturesAndItsLinksKeepIt(): void
    {
        $never = $this->anOrganization('Jamais');
        $spoken = $this->anOrganization('Récente');
        $this->noteACall($spoken, '2026-10-10T09:00:00+00:00');

        $listed = $this->requestJson('GET', '/api/organizations?temperature=cold,none');
        $ids = array_column(self::recordsAt($listed, 'items'), 'id');

        $this->assertContains($never, $ids);
        $this->assertNotContains($spoken, $ids);
        $this->assertSame('/api/organizations?temperature=cold,none', self::stringAt($listed, '_links', 'self', 'href'));
    }

    public function testAnUnknownTemperatureIsRefused(): void
    {
        $problem = $this->requestJson('GET', '/api/organizations?temperature=hot,frozen');

        $this->assertResponseStatusCodeSame(422);
        $this->assertSame(['temperature'], $this->violatedFields($problem));
        $this->assertSame('Give temperatures among hot, warm, mild, cool, cold and none, separated by commas.', self::stringAt($problem, 'violations', 0, 'title'));
    }

    public function testTheOrganizationsComeFromTheWarmestOrFromTheColdest(): void
    {
        $never = $this->anOrganization('Jamais');
        $old = $this->anOrganization('Ancienne');
        $recent = $this->anOrganization('Récente');
        $this->noteACall($old, '2026-06-01T09:00:00+00:00');
        $this->noteACall($recent, '2026-10-14T09:00:00+00:00');

        $this->assertSame(
            [['Récente', 'Ancienne', 'Jamais'], ['Jamais', 'Ancienne', 'Récente']],
            [$this->namesListed('/api/organizations?order=warmest', [$never, $old, $recent]), $this->namesListed('/api/organizations?order=coldest', [$never, $old, $recent])],
        );
    }

    public function testTheOrganizationsToLocateGiveNoFollowUp(): void
    {
        $this->noteACall($this->anOrganization('ACME'), '2026-10-10T09:00:00+00:00');

        $toLocate = self::recordAt($this->requestJson('GET', '/api/organizations-to-locate'), 'items', 0);

        $this->assertArrayNotHasKey('followUp', $toLocate);
    }

    /**
     * @param list<Role> $roles
     */
    #[DataProvider('everyProspector')]
    public function testEveryProspectorListsTheOrganizationsFromTheOldestLastExchange(string $member, array $roles): void
    {
        $recent = $this->anOrganization('Récente');
        $old = $this->anOrganization('Ancienne');
        $this->noteACall($recent, '2026-10-14T09:00:00+00:00');
        $this->noteACall($old, '2026-10-01T09:00:00+00:00');
        $this->login($this->aMemberOfTheFixtures($member, ...$roles));

        $this->assertSame(['Ancienne', 'Récente'], $this->namesListed('/api/organizations?order=lastExchangeAscending', [$old, $recent]));
    }

    /**
     * @return iterable<string, array{string, list<Role>}>
     */
    public static function everyProspector(): iterable
    {
        yield 'with the right to manage personal data' => ['prospector', [Role::User, Role::Prospector, Role::PersonalData]];
        yield 'without the right to manage personal data' => ['prospector-without-the-right', [Role::User, Role::Prospector]];
        yield 'an administrator' => ['administrator', [Role::Prospector, Role::Admin]];
    }

    public function testTheOrganizationsComeFromTheLatestLastExchangeAndTheirLinksKeepTheOrder(): void
    {
        $old = $this->anOrganization('Ancienne');
        $recent = $this->anOrganization('Récente');
        $this->noteACall($old, '2026-10-01T09:00:00+00:00');
        $this->noteACall($recent, '2026-10-14T09:00:00+00:00');

        $listed = $this->requestJson('GET', '/api/organizations?order=lastExchangeDescending');
        $this->assertSame($recent, self::stringAt($listed, 'items', 0, 'id'));
        $this->assertStringContainsString('order=lastExchangeDescending', self::stringAt($listed, '_links', 'self', 'href'));
    }

    public function testWithoutNextStepKeepsTheOrganizationsWithNeitherAnExchangeToComeNorAnOpenToDo(): void
    {
        $idle = $this->anOrganization('Sans suite');
        $busy = $this->anOrganization('Occupée');
        $this->requestJson('POST', '/api/organizations/'.$busy.'/to-dos', ['text' => 'Relancer', 'dueOn' => '2026-10-18']);

        $ids = array_column(self::recordsAt($this->requestJson('GET', '/api/organizations?withoutNextStep=1'), 'items'), 'id');

        $this->assertContains($idle, $ids);
        $this->assertNotContains($busy, $ids);
    }

    public function testTheLinksOfAListWithoutNextStepKeepTheFilter(): void
    {
        $this->assertSame('/api/organizations?withoutNextStep=1', self::stringAt($this->requestJson('GET', '/api/organizations?withoutNextStep=1'), '_links', 'self', 'href'));
    }

    public function testTheNextSliceOfAnOrderedListKeepsTheOrder(): void
    {
        $created = array_map(fn (int $number): string => $this->anOrganization(sprintf('Ordonnée %02d', $number)), range(1, 21));

        $first = $this->requestJson('GET', '/api/organizations?order=lastExchangeAscending');
        $next = self::stringAt($first, '_links', 'next', 'href');
        $second = $this->requestJson('GET', $next);

        $this->assertStringContainsString('order=lastExchangeAscending', $next);
        $listed = Typed::strings([...array_column(self::recordsAt($first, 'items'), 'id'), ...array_column(self::recordsAt($second, 'items'), 'id')]);
        $this->assertSame(array_reverse($created), array_values(array_intersect($listed, $created)));
    }

    public function testAnUnknownOrderIsRefused(): void
    {
        $problem = $this->requestJson('GET', '/api/organizations?order=byName');

        $this->assertResponseStatusCodeSame(422);
        $this->assertSame(['order'], $this->violatedFields($problem));
    }

    private function anOrganization(string $name): string
    {
        return self::stringAt($this->requestJson('POST', '/api/organizations', ['legalIdentity' => ['corporateName' => $name]]), 'id');
    }

    private function noteACall(string $organization, string $occurredAt): void
    {
        $this->requestJson('POST', '/api/organizations/'.$organization.'/exchanges', ['exchange' => ['channel' => 'call', 'direction' => 'outbound', 'occurredAt' => $occurredAt]]);
        $this->assertResponseStatusCodeSame(201);
    }

    /**
     * The names of the organizations the list gives, among those asked for.
     *
     * @param list<string> $among
     *
     * @return list<string>
     */
    private function namesListed(string $url, array $among): array
    {
        $items = array_filter(self::recordsAt($this->requestJson('GET', $url), 'items'), static fn (array $item): bool => in_array($item['id'], $among, true));

        return Typed::strings(array_column($items, 'name'));
    }
}
