<?php

declare(strict_types=1);

namespace Tests\App\Api;

use App\Demo\DemoData;
use PHPUnit\Framework\Attributes\Group;
use Prospecter\Core\Accounts\Domain\Model\Role;
use Prospecter\Core\PersonalData\Domain\Model\ContactCard;
use Prospecter\Core\PersonalData\Domain\Model\Person;
use Prospecter\Core\PersonalData\Domain\Model\PersonId;
use Prospecter\Core\PersonalData\Domain\Model\PersonName;
use Prospecter\Core\PersonalData\Domain\Model\Reader;
use Prospecter\Core\PersonalData\Domain\Repository\PersonRepository;
use Prospecter\Core\Prospecting\Domain\Model\Channel;
use Prospecter\Core\Prospecting\Domain\Model\ContactCorrespondent;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\ContactToAttach;
use Prospecter\Core\Prospecting\Domain\Model\Duration;
use Prospecter\Core\Prospecting\Domain\Model\Exchange;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeFacts;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeId;
use Prospecter\Core\Prospecting\Domain\Model\Prospector;
use Prospecter\Core\Prospecting\Domain\Repository\ContactToAttachRepository;
use Prospecter\Core\Prospecting\Domain\Repository\ExchangeRepository;
use Prospecter\Core\SharedKernel\Application\Port\Events;
use Prospecter\Core\SharedKernel\Domain\Contact\ContactDetails;
use Prospecter\Core\SharedKernel\Domain\Contact\Email;
use Prospecter\Core\SharedKernel\Domain\Gesture\Gesture;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;
use Tests\App\Base\ActsAsItsEndpoint;
use Tests\App\Base\ApiTestCase;
use Tests\App\Base\ReadsResources;

/**
 * The contacts waiting for the member who met them to attach them to an organization (ADR 0146): on their dashboard
 * with the day they are erased, on their page, the organization of the domain of their email proposed, met again by
 * their holder only. The clock of the tests says it is 2026-10-15 09:00 UTC.
 */
#[Group('api')]
class ContactsToAttachApiTest extends ApiTestCase
{
    use ActsAsItsEndpoint;
    use ReadsResources;

    private const string TO_PROCESS = '/api/me/exchanges-to-process';
    private const string CAMPAIGN_TAG = '#CAMPAIGN_447';
    private const string DAY_OF_THE_TO_DO = '/api/me/calendar?from=2026-10-16T00:00:00%2B02:00&to=2026-10-17T00:00:00%2B02:00';

    private string $grace;
    private string $bob;

    protected function setUp(): void
    {
        parent::setUp();
        $this->grace = $this->aContactToAttachOf('prospector-user', 'Grace', 'Hopper', 'grace@acme.test', '2026-10-20 14:00 Europe/Paris');
        $this->bob = $this->aContactToAttachOf('prospector-user', 'Bob', 'Martin', 'bob.martin@gmail.com', '2026-10-18 10:00 Europe/Paris');
    }

    public function testTheContactsIHoldWaitingToBeAttachedAreToProcessTheFirstErasedFirst(): void
    {
        $this->login();

        $toAttach = $this->mine(self::recordsAt($this->requestJson('GET', self::TO_PROCESS), 'contactsToAttach'));

        $this->assertResponseStatusCodeSame(200);
        $this->assertSame([$this->bob, $this->grace], array_column($toAttach, 'id'));
        $this->assertSame([
            'id' => $this->grace,
            'name' => ['firstName' => 'Grace', 'lastName' => 'Hopper'],
            'email' => 'grace@acme.test',
            'lastMeetingAt' => '2026-10-20T12:00:00+00:00',
            'erasableFrom' => '2026-11-18T23:00:00+00:00',
            '_links' => [
                'self' => ['href' => '/api/contacts/'.$this->grace, 'method' => 'GET'],
                'proposedOrganization' => ['href' => '/api/contacts/'.$this->grace.'/proposed-organization', 'method' => 'GET'],
            ],
        ], $toAttach[1]);
    }

    public function testAContactToAttachErasedBeforeTheReactionsFollowIsNoLongerToProcess(): void
    {
        $repository = self::service(PersonRepository::class);
        $repository->remove($repository->get(new PersonId($this->grace)));
        $this->login();

        $toAttach = $this->mine(self::recordsAt($this->requestJson('GET', self::TO_PROCESS), 'contactsToAttach'));

        $this->assertSame([$this->bob], array_column($toAttach, 'id'));
    }

    public function testWithoutTheRightTheirHolderGetsNoProposal(): void
    {
        $louise = $this->aContactToAttachOf('assistant-user', 'Louise', 'Michel', 'louise@acme.test', '2026-10-20 14:00 Europe/Paris');
        $this->login('assistant-user');

        $toAttach = self::recordsAt($this->requestJson('GET', self::TO_PROCESS), 'contactsToAttach');

        $this->assertSame([$louise], array_column($toAttach, 'id'));
        $this->assertSame(['self'], array_keys(self::recordAt($toAttach, 0, '_links')));
        $this->assertArrayNotHasKey('proposedOrganization', self::recordAt($this->requestJson('GET', '/api/contacts/'.$louise), '_links'));
    }

    public function testTheirHolderWithoutTheRightPlansWithThem(): void
    {
        $louise = $this->aContactToAttachOf('assistant-user', 'Louise', 'Michel', 'louise@acme.test', '2026-10-20 14:00 Europe/Paris');
        $this->login('assistant-user');

        $this->requestJson('POST', '/api/contacts/'.$louise.'/upcoming-exchanges', ['channel' => 'call', 'occurredAt' => '2026-10-25T09:00:00+00:00']);
        $this->assertResponseStatusCodeSame(201);
    }

    public function testThePageOfAContactToAttachLinksTheProposalToTheirHolderWithTheRightOnly(): void
    {
        $this->login();
        $this->assertSame(['href' => '/api/contacts/'.$this->grace.'/proposed-organization', 'method' => 'GET'], self::valueAt($this->requestJson('GET', '/api/contacts/'.$this->grace), '_links', 'proposedOrganization'));

        $this->login($this->aMemberOfTheFixtures('administrator', Role::User, Role::Prospector, Role::PersonalData, Role::Admin));
        $this->assertArrayNotHasKey('proposedOrganization', self::recordAt($this->requestJson('GET', '/api/contacts/'.$this->grace), '_links'));
    }

    public function testTheirExchangesSayTheyAreWithAContactToAttach(): void
    {
        $this->login();

        $this->assertSame([true], array_column(self::recordsAt($this->requestJson('GET', '/api/contacts/'.$this->grace.'/upcoming-exchanges'), 'items'), 'contactToAttach'));
    }

    public function testTheContactsToAttachOfAColleagueAreNotMine(): void
    {
        $this->login($this->aMemberOfTheFixtures('administrator', Role::User, Role::Prospector, Role::PersonalData, Role::Admin));

        $this->assertSame([], $this->requestJson('GET', self::TO_PROCESS)['contactsToAttach']);
    }

    public function testAnUnknownContactGetsNoProposalButIsNotFound(): void
    {
        $this->login();

        $problem = $this->requestJson('GET', '/api/contacts/'.self::newIdentity().'/proposed-organization');

        $this->assertResponseStatusCodeSame(404);
        $this->assertSame('unknownContact', $problem['reason']);
    }

    public function testTheOrganizationOfTheDomainOfTheirEmailIsProposed(): void
    {
        $this->login();
        $acme = self::stringAt($this->requestJson('POST', '/api/organizations', ['legalIdentity' => ['corporateName' => 'ACME'], 'contactDetails' => ['email' => 'contact@acme.test']]), 'id');

        $this->assertSame(['id' => $acme, 'name' => 'ACME'], $this->organizationProposedTo($this->grace));
        $this->assertResponseStatusCodeSame(200);
    }

    public function testTheProposedOrganizationOffersToAttachTheContact(): void
    {
        $this->login();
        $acme = self::stringAt($this->requestJson('POST', '/api/organizations', ['legalIdentity' => ['corporateName' => 'ACME'], 'contactDetails' => ['email' => 'contact@acme.test']]), 'id');

        $this->assertSame([
            'self' => ['href' => '/api/organizations/'.$acme, 'method' => 'GET'],
            'addContact' => ['href' => '/api/organizations/'.$acme.'/contacts', 'method' => 'POST'],
        ], self::valueAt($this->requestJson('GET', '/api/contacts/'.$this->grace.'/proposed-organization'), 'organization', '_links'));
    }

    public function testAnOrganizationWhoseEmailChangedIsProposedByItsNewDomainOnly(): void
    {
        $this->login();
        $acme = self::stringAt($this->requestJson('POST', '/api/organizations', ['legalIdentity' => ['corporateName' => 'ACME'], 'contactDetails' => ['email' => 'contact@acme.test']]), 'id');

        $this->requestJson('PATCH', '/api/organizations/'.$acme.'/contact-details', ['email' => 'hello@acme-group.test', 'phoneNumber' => null, 'language' => null]);

        $this->assertSame(['organization' => null], $this->requestJson('GET', '/api/contacts/'.$this->grace.'/proposed-organization'));
    }

    public function testAnOrganizationWhoseEmailChangedWithinItsDomainIsStillProposed(): void
    {
        $this->login();
        $acme = self::stringAt($this->requestJson('POST', '/api/organizations', ['legalIdentity' => ['corporateName' => 'ACME'], 'contactDetails' => ['email' => 'contact@acme.test']]), 'id');

        $this->requestJson('PATCH', '/api/organizations/'.$acme.'/contact-details', ['email' => 'hello@acme.test', 'phoneNumber' => null, 'language' => null]);

        $this->assertSame(['id' => $acme, 'name' => 'ACME'], $this->organizationProposedTo($this->grace));
    }

    public function testTheKeysRebuiltWriteTheDomainOfTheEmailOfAnOrganizationAgain(): void
    {
        $this->login();
        $acme = self::stringAt($this->requestJson('POST', '/api/organizations', ['legalIdentity' => ['corporateName' => 'ACME'], 'contactDetails' => ['email' => 'contact@acme.test']]), 'id');
        self::tableOf('prospecting')->batch([], [['EMAIL_DOMAIN#'.DemoData::SOLEAN_IT.'#acme.test', 'ORGANIZATION#'.$acme]]);

        new CommandTester(new Application(self::$kernel ?? self::bootKernel())->find('app:keys:rebuild'))->execute([]);

        $this->assertSame(['id' => $acme, 'name' => 'ACME'], $this->organizationProposedTo($this->grace));
    }

    #[Group('core-rule')]
    public function testAPublicMailboxProposesNoOrganization(): void
    {
        $this->login();
        $this->requestJson('POST', '/api/organizations', ['legalIdentity' => ['corporateName' => 'Les amis de Gmail'], 'contactDetails' => ['email' => 'amis@gmail.com']]);

        $this->assertSame(['organization' => null], $this->requestJson('GET', '/api/contacts/'.$this->bob.'/proposed-organization'));
    }

    public function testThePageOfAContactToAttachSaysWhenTheyAreErasedToTheirHolderOnly(): void
    {
        $this->login();
        $this->assertSame(['lastMeetingAt' => '2026-10-20T12:00:00+00:00', 'erasableFrom' => '2026-11-18T23:00:00+00:00', 'colleagues' => []], $this->requestJson('GET', '/api/contacts/'.$this->grace)['toAttach']);

        $this->login($this->aMemberOfTheFixtures('administrator', Role::User, Role::Prospector, Role::PersonalData, Role::Admin));
        $this->assertArrayNotHasKey('toAttach', $this->requestJson('GET', '/api/contacts/'.$this->grace));
        $this->assertResponseStatusCodeSame(200);
    }

    public function testTheirHolderPlansAndNotesAToDoWithThem(): void
    {
        $this->login();

        $this->requestJson('POST', '/api/contacts/'.$this->grace.'/upcoming-exchanges', ['channel' => 'call', 'occurredAt' => '2026-10-25T09:00:00+00:00']);
        $this->assertResponseStatusCodeSame(201);
        $this->requestJson('POST', '/api/contacts/'.$this->grace.'/to-dos', ['text' => 'Envoyer la proposition', 'dueOn' => '2026-10-16']);
        $this->assertResponseStatusCodeSame(201);
    }

    public function testAColleagueReadsTheirTimelineButNotesNorPlansNothing(): void
    {
        $this->login($this->aMemberOfTheFixtures('administrator', Role::User, Role::Prospector, Role::PersonalData, Role::Admin));

        $links = self::recordAt($this->requestJson('GET', '/api/contacts/'.$this->grace.'/exchanges'), '_links');
        $this->assertSame([false, false], [isset($links['noteExchange']), isset($links['planExchange'])]);
        $noted = $this->requestJson('POST', '/api/contacts/'.$this->grace.'/exchanges', ['channel' => 'call', 'direction' => 'outbound', 'occurredAt' => '2026-10-14T09:00:00+00:00']);
        $this->assertSame([403, 'contactToAttachOfAnother'], [$this->client->getResponse()->getStatusCode(), $noted['reason']]);
        $toDo = $this->requestJson('POST', '/api/contacts/'.$this->grace.'/to-dos', ['text' => 'Envoyer la proposition', 'dueOn' => '2026-10-16']);
        $this->assertSame([403, 'contactToAttachOfAnother'], [$this->client->getResponse()->getStatusCode(), $toDo['reason']]);
    }

    public function testTheContactsListNamesTheColleagueWhoHoldsAContactToAttach(): void
    {
        $this->login($this->aMemberOfTheFixtures('administrator', Role::User, Role::Prospector, Role::PersonalData, Role::Admin));

        $grace = $this->foundIn('/api/contacts?q=hopper', $this->grace);

        $this->assertSame(['name' => ['firstName' => 'Camille', 'lastName' => 'Martin'], 'email' => 'prospector@solean-it.io'], $grace['heldBy']);
    }

    public function testTheContactsListNamesNoHolderOfTheContactsToAttachIHold(): void
    {
        $this->login();

        $this->assertNull($this->foundIn('/api/contacts?q=hopper', $this->grace)['heldBy']);
    }

    public function testTheContactsListHidesTheContactsAColleagueHoldsOnRequest(): void
    {
        $this->login($this->aMemberOfTheFixtures('administrator', Role::User, Role::Prospector, Role::PersonalData, Role::Admin));

        $page = $this->requestJson('GET', '/api/contacts?q=hopper&withoutOthersContacts=true');

        $this->assertNotContains($this->grace, array_column(self::recordsAt($page, 'items'), 'id'));
        $this->assertSame('/api/contacts?q=hopper&withoutOthersContacts=true', self::recordAt($page, '_links', 'self')['href']);
    }

    public function testTheContactsListKeepsTheContactsToAttachIHoldOnRequest(): void
    {
        $this->login();

        $page = $this->requestJson('GET', '/api/contacts?q=hopper&withoutOthersContacts=true');

        $this->assertContains($this->grace, array_column(self::recordsAt($page, 'items'), 'id'));
    }

    public function testTheNextSliceHidesTheContactsAColleagueHoldsToo(): void
    {
        $administrator = $this->aMemberOfTheFixtures('administrator', Role::User, Role::Prospector, Role::PersonalData, Role::Admin);
        $mine = array_map(fn (int $number): string => $this->aContactToAttachOf($administrator, 'Prospect', sprintf('%02d', $number), sprintf('prospect%02d@acme.test', $number), '2026-10-20 14:00 Europe/Paris'), range(1, 21));
        $this->login($administrator);

        $first = $this->requestJson('GET', '/api/contacts?q=prospect&withoutOthersContacts=true');
        $next = self::stringAt($first, '_links', 'next', 'href');
        $following = $this->requestJson('GET', $next);

        $this->assertStringStartsWith('/api/contacts?q=prospect&withoutOthersContacts=true&after=', $next);
        $this->assertSame(array_reverse($mine), [...array_column(self::recordsAt($first, 'items'), 'id'), ...array_column(self::recordsAt($following, 'items'), 'id')]);
    }

    public function testAColleagueDoesNotPlanWithThem(): void
    {
        $this->login($this->aMemberOfTheFixtures('administrator', Role::User, Role::Prospector, Role::PersonalData, Role::Admin));

        $refused = $this->requestJson('POST', '/api/contacts/'.$this->grace.'/upcoming-exchanges', ['channel' => 'call', 'occurredAt' => '2026-10-25T09:00:00+00:00']);

        $this->assertResponseStatusCodeSame(403);
        $this->assertSame('contactToAttachOfAnother', $refused['reason']);
    }

    public function testATagSearchSaysWhichContactsAreToAttach(): void
    {
        $this->login();
        $acme = self::stringAt($this->requestJson('POST', '/api/organizations', ['legalIdentity' => ['corporateName' => 'ACME']]), 'id');
        $ada = self::stringAt($this->requestJson('POST', '/api/contacts', ['name' => ['firstName' => 'Ada', 'lastName' => 'Lovelace'], 'contactDetails' => ['email' => 'ada@acme.test'], 'organizationIds' => [$acme]]), 'id');
        $this->requestJson('POST', '/api/contacts/'.$ada.'/tags', ['tags' => [self::CAMPAIGN_TAG]]);
        $this->requestJson('POST', '/api/contacts/'.$this->grace.'/tags', ['tags' => [self::CAMPAIGN_TAG]]);

        $found = self::recordsAt($this->requestJson('GET', '/api/tagged-contacts?tags='.substr(self::CAMPAIGN_TAG, 1)), 'items');

        $toAttach = array_column(array_map(static fn (array $contact): array => [self::stringAt($contact, 'id'), self::valueAt($contact, 'tags', 'toAttach')], $found), 1, 0);
        $this->assertSame([$ada => false, $this->grace => true], [$ada => $toAttach[$ada] ?? null, $this->grace => $toAttach[$this->grace] ?? null]);
    }

    public function testACampaignSearchLeavesThemOut(): void
    {
        $this->login();
        $this->requestJson('POST', '/api/contacts/'.$this->grace.'/tags', ['tags' => [self::CAMPAIGN_TAG]]);
        $id = $this->aCampaign();

        $refused = $this->requestJson('POST', '/api/campaigns/'.$id.'/freeze');

        $this->assertSame([422, 'campaignWithoutRecipient'], [$this->client->getResponse()->getStatusCode(), $refused['reason']]);
    }

    public function testTheirHolderDoesNotAddThemToACampaignByHand(): void
    {
        $this->login();
        $acme = self::stringAt($this->requestJson('POST', '/api/organizations', ['legalIdentity' => ['corporateName' => 'ACME']]), 'id');
        $ada = self::stringAt($this->requestJson('POST', '/api/contacts', ['name' => ['firstName' => 'Ada', 'lastName' => 'Lovelace'], 'contactDetails' => ['email' => 'ada@acme.test'], 'organizationIds' => [$acme]]), 'id');
        $this->requestJson('POST', '/api/contacts/'.$ada.'/tags', ['tags' => [self::CAMPAIGN_TAG]]);
        $id = $this->aCampaign();
        $this->requestJson('POST', '/api/campaigns/'.$id.'/freeze');
        $this->assertResponseStatusCodeSame(200);

        $refused = $this->requestJson('POST', '/api/campaigns/'.$id.'/recipients', ['contactId' => $this->grace]);

        $this->assertSame(
            [422, 'contactToAttach', 'contactId', ['contact' => 'Grace Hopper']],
            [$this->client->getResponse()->getStatusCode(), $refused['reason'], self::valueAt($refused, 'violations', 0, 'propertyPath'), self::valueAt($refused, 'violations', 0, 'context')],
        );
    }

    public function testAttachedTheyAreNoLongerToAttachTheirMeetingKeptForTheOrganization(): void
    {
        $this->login();
        $acme = self::stringAt($this->requestJson('POST', '/api/organizations', ['legalIdentity' => ['corporateName' => 'ACME']]), 'id');

        $this->requestJson('POST', '/api/organizations/'.$acme.'/contacts', ['personId' => $this->grace]);

        $this->assertSame([$this->bob], array_column($this->mine(self::recordsAt($this->requestJson('GET', self::TO_PROCESS), 'contactsToAttach')), 'id'));
        $upcoming = self::recordsAt($this->requestJson('GET', '/api/contacts/'.$this->grace.'/upcoming-exchanges'), 'items');
        $this->assertSame([[[$acme], false]], array_map(static fn (array $exchange): array => [$exchange['organizationIds'], $exchange['contactToAttach']], $upcoming));
    }

    public function testThePageOfAContactToAttachOffersTheTransferToTheirHolderOnly(): void
    {
        $this->login('assistant-user');
        $louise = $this->aContactToAttachOf('assistant-user', 'Louise', 'Michel', 'louise@acme.test', '2026-10-20 14:00 Europe/Paris');
        $this->assertSame(['href' => '/api/contacts/'.$louise.'/transfers', 'method' => 'POST'], self::valueAt($this->requestJson('GET', '/api/contacts/'.$louise), '_links', 'transfer'));

        $this->login();
        $this->assertArrayNotHasKey('transfer', self::recordAt($this->requestJson('GET', '/api/contacts/'.$louise), '_links'));
    }

    public function testThePageOfAContactToAttachOffersTheColleaguesWhoManagePersonalData(): void
    {
        $colleague = $this->aMemberOfTheFixtures('administrator', Role::User, Role::Prospector, Role::PersonalData, Role::Admin);
        $this->login();

        $toAttach = self::recordAt($this->requestJson('GET', '/api/contacts/'.$this->grace), 'toAttach');

        $this->assertSame(
            [['id' => $this->memberIdOf($colleague), 'name' => ['firstName' => null, 'lastName' => null], 'email' => null]],
            self::valueAt($toAttach, 'colleagues'),
        );
    }

    public function testTheColleaguesOfferedAreNamedAsTheirProfilesSay(): void
    {
        $louise = $this->aContactToAttachOf('assistant-user', 'Louise', 'Michel', 'louise@acme.test', '2026-10-20 14:00 Europe/Paris');
        $this->login('assistant-user');

        $toAttach = self::recordAt($this->requestJson('GET', '/api/contacts/'.$louise), 'toAttach');

        $this->assertSame(
            [['id' => $this->memberIdOf('prospector-user'), 'name' => ['firstName' => 'Camille', 'lastName' => 'Martin'], 'email' => 'prospector@solean-it.io']],
            self::valueAt($toAttach, 'colleagues'),
        );
    }

    public function testTheirHolderTransfersThemToAColleagueWhoHoldsThemFromThen(): void
    {
        $colleague = $this->aMemberOfTheFixtures('administrator', Role::User, Role::Prospector, Role::PersonalData, Role::Admin);
        $this->login();

        $this->requestJson('POST', '/api/contacts/'.$this->grace.'/transfers', ['colleagueId' => $this->memberIdOf($colleague)]);

        $this->assertResponseStatusCodeSame(204);
        $this->assertSame([$this->bob], array_column($this->mine(self::recordsAt($this->requestJson('GET', self::TO_PROCESS), 'contactsToAttach')), 'id'));
        $this->login($colleague);
        $this->assertSame([$this->grace], array_column($this->mine(self::recordsAt($this->requestJson('GET', self::TO_PROCESS), 'contactsToAttach')), 'id'));
    }

    public function testTheirToDoStillToDoGoesToTheColleagueTheyAreTransferredTo(): void
    {
        $colleague = $this->aMemberOfTheFixtures('administrator', Role::User, Role::Prospector, Role::PersonalData, Role::Admin);
        $this->login();
        $toDo = self::stringAt($this->requestJson('POST', '/api/contacts/'.$this->grace.'/to-dos', ['text' => 'Envoyer la proposition', 'dueOn' => '2026-10-16']), 'id');

        $this->requestJson('POST', '/api/contacts/'.$this->grace.'/transfers', ['colleagueId' => $this->memberIdOf($colleague)]);

        $this->assertSame([false, false], [$this->isAmongMyToDos($toDo), $this->isInMyCalendar($toDo)]);
        $this->login($colleague);
        $this->assertSame([true, true], [$this->isAmongMyToDos($toDo), $this->isInMyCalendar($toDo)]);
    }

    public function testTheAiTransfersAContactToAttachToAColleague(): void
    {
        $colleague = $this->aMemberOfTheFixtures('administrator', Role::User, Role::Prospector, Role::PersonalData, Role::Admin);

        $transferred = $this->assertTheToolActsAsItsEndpoint('transfer-contact', ['id' => $this->grace, 'colleagueId' => $this->memberIdOf($colleague)]);

        $this->assertSame([$this->grace, false], [$transferred['id'], isset($transferred['toAttach'])]);
    }

    public function testTheirHolderWithoutTheRightTransfersThemToo(): void
    {
        $louise = $this->aContactToAttachOf('assistant-user', 'Louise', 'Michel', 'louise@acme.test', '2026-10-20 14:00 Europe/Paris');
        $this->login('assistant-user');

        $this->requestJson('POST', '/api/contacts/'.$louise.'/transfers', ['colleagueId' => $this->memberIdOf('prospector-user')]);

        $this->assertResponseStatusCodeSame(204);
    }

    public function testAMemberWhoDoesNotProspectTransfersNothing(): void
    {
        $this->login($this->aMemberOfTheFixtures('member', Role::User));

        $refused = $this->requestJson('POST', '/api/contacts/'.$this->grace.'/transfers', ['colleagueId' => $this->memberIdOf('prospector-user')]);

        $this->assertSame([403, 'roleNotAllowed'], [$this->client->getResponse()->getStatusCode(), $refused['reason']]);
    }

    public function testAColleagueDoesNotTransferThem(): void
    {
        $this->login($this->aMemberOfTheFixtures('administrator', Role::User, Role::Prospector, Role::PersonalData, Role::Admin));

        $refused = $this->requestJson('POST', '/api/contacts/'.$this->grace.'/transfers', ['colleagueId' => $this->memberIdOf('administrator')]);

        $this->assertSame([403, 'contactToAttachOfAnother'], [$this->client->getResponse()->getStatusCode(), $refused['reason']]);
    }

    public function testAnAttachedContactIsNotTransferred(): void
    {
        $colleague = $this->aMemberOfTheFixtures('administrator', Role::User, Role::Prospector, Role::PersonalData, Role::Admin);
        $this->login();
        $acme = self::stringAt($this->requestJson('POST', '/api/organizations', ['legalIdentity' => ['corporateName' => 'ACME']]), 'id');
        $this->requestJson('POST', '/api/organizations/'.$acme.'/contacts', ['personId' => $this->grace]);

        $refused = $this->requestJson('POST', '/api/contacts/'.$this->grace.'/transfers', ['colleagueId' => $this->memberIdOf($colleague)]);

        $this->assertSame(
            [409, 'notAContactToAttach', ['contactId' => $this->grace]],
            [$this->client->getResponse()->getStatusCode(), $refused['reason'], self::valueAt($refused, 'violations', 0, 'context')],
        );
    }

    public function testAColleagueWithoutTheRightToManagePersonalDataDoesNotReceiveThem(): void
    {
        $this->login();

        $refused = $this->requestJson('POST', '/api/contacts/'.$this->grace.'/transfers', ['colleagueId' => $this->memberIdOf('assistant-user')]);

        $this->assertSame(
            [422, 'colleagueWithoutPersonalData', ['colleagueId' => $this->memberIdOf('assistant-user')]],
            [$this->client->getResponse()->getStatusCode(), $refused['reason'], self::valueAt($refused, 'violations', 0, 'context')],
        );
    }

    public function testAnUnknownColleagueIsNotFound(): void
    {
        $this->login();

        $refused = $this->requestJson('POST', '/api/contacts/'.$this->grace.'/transfers', ['colleagueId' => self::newIdentity()]);

        $this->assertSame([404, 'unknownProspector'], [$this->client->getResponse()->getStatusCode(), $refused['reason']]);
    }

    public function testATransferNamesItsColleagueByTheirId(): void
    {
        $this->login();

        $refused = $this->requestJson('POST', '/api/contacts/'.$this->grace.'/transfers', ['colleagueId' => 'Grace Hopper']);

        $this->assertSame([422, 'colleagueId'], [$this->client->getResponse()->getStatusCode(), self::valueAt($refused, 'violations', 0, 'propertyPath')]);
    }

    public function testATransferNamesItsColleague(): void
    {
        $this->login();

        $refused = $this->requestJson('POST', '/api/contacts/'.$this->grace.'/transfers', []);

        $this->assertSame([422, 'colleagueId'], [$this->client->getResponse()->getStatusCode(), self::valueAt($refused, 'violations', 0, 'propertyPath')]);
    }

    private function isAmongMyToDos(string $toDo): bool
    {
        return in_array($toDo, array_column(self::recordsAt($this->requestJson('GET', '/api/me/to-dos'), 'toDos'), 'id'), true);
    }

    private function isInMyCalendar(string $toDo): bool
    {
        return in_array($toDo, array_column(self::recordsAt($this->requestJson('GET', self::DAY_OF_THE_TO_DO), 'toDos'), 'id'), true);
    }

    /**
     * The organization proposed to a contact, by its id and its name.
     *
     * @return array<string, mixed>
     */
    private function organizationProposedTo(string $contact): array
    {
        return array_intersect_key(self::recordAt($this->requestJson('GET', '/api/contacts/'.$contact.'/proposed-organization'), 'organization'), ['id' => true, 'name' => true]);
    }

    /**
     * Those the test arranged, among those of the demonstration.
     *
     * @param list<array<string, mixed>> $contactsToAttach
     *
     * @return list<array<string, mixed>>
     */
    private function mine(array $contactsToAttach): array
    {
        return array_values(array_filter($contactsToAttach, fn (array $contact): bool => in_array($contact['id'], [$this->grace, $this->bob], true)));
    }

    private function aCampaign(): string
    {
        return self::stringAt($this->requestJson('POST', '/api/campaigns', ['name' => 'Relance', 'channel' => 'email', 'tags' => [self::CAMPAIGN_TAG], 'message' => 'Bonjour {firstName}', 'subject' => 'Une question']), 'id');
    }

    /**
     * @return array<string, mixed>
     */
    private function foundIn(string $search, string $contact): array
    {
        $found = array_values(array_filter(self::recordsAt($this->requestJson('GET', $search), 'items'), static fn (array $item): bool => $contact === $item['id']));
        $this->assertCount(1, $found, sprintf('%s was expected among the contacts found', $contact));

        return $found[0];
    }

    /**
     * Arranged as the booking of a meeting will: the person collected without organization, met by the member, the
     * meeting planned and held by them.
     */
    private function aContactToAttachOf(string $holder, string $firstName, string $lastName, string $email, string $meeting): string
    {
        $member = new MemberId($this->memberIdOf($holder));
        $at = new \DateTimeImmutable('2026-10-15 09:00 UTC');
        $person = Person::collectToAttach(new Reader($member, $this->accountOfTheFixtures(), new PersonId(self::newIdentity()), true), new PersonId(self::newIdentity()), new ContactCard(new PersonName($firstName, $lastName), new ContactDetails(new Email($email))), $at);
        self::service(PersonRepository::class)->save($person);
        self::service(Events::class)->publish(...$person->releaseEvents());
        $prospector = new Prospector($member, $this->accountOfTheFixtures(), managesPersonalData: true);
        $contactToAttach = ContactToAttach::metBy($prospector, new ContactId($person->id()->value), new \DateTimeImmutable($meeting), $at);
        self::service(ContactToAttachRepository::class)->save($contactToAttach);
        self::service(Events::class)->publish(...$contactToAttach->releaseEvents());
        $facts = ExchangeFacts::planned(Channel::VideoCall, new \DateTimeImmutable($meeting), Duration::inMinutes(null), null);
        self::service(ExchangeRepository::class)->save(Exchange::planned(new Gesture($this->accountOfTheFixtures(), $member, $at), new ExchangeId(self::newIdentity()), new ContactCorrespondent(new ContactId($person->id()->value), []), $facts));

        return $person->id()->value;
    }
}
