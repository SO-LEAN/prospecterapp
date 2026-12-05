<?php

declare(strict_types=1);

namespace Tests\App\Api;

use PHPUnit\Framework\Attributes\Group;
use Prospecter\Core\Accounts\Domain\Model\Role;
use Prospecter\Core\PersonalData\Domain\Model\ContactCard;
use Prospecter\Core\PersonalData\Domain\Model\Person;
use Prospecter\Core\PersonalData\Domain\Model\PersonId;
use Prospecter\Core\PersonalData\Domain\Model\Purpose;
use Prospecter\Core\PersonalData\Domain\Repository\PersonRepository;
use Prospecter\Core\SharedKernel\Domain\Contact\ContactDetails;
use Prospecter\Core\SharedKernel\Domain\Contact\Email;
use Prospecter\Core\SharedKernel\Domain\Gesture\Gesture;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Tests\App\Base\ApiTestCase;
use Tests\App\Base\ReadsResources;

#[Group('api')]
class AccountApiTest extends ApiTestCase
{
    use ReadsResources;

    /** The links of the creations my account may offer me. */
    private const array CREATIONS = ['startProspecting', 'collect', 'prepare'];

    /** The links of the sections my account may lead me to. */
    private const array SECTIONS = ['dashboard', 'organizations', 'contacts', 'calendar', 'campaigns', 'toDos'];

    /** The templates of the records my account may let me read. */
    private const array RECORDS = ['organization', 'contact', 'campaign'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->login();
    }

    public function testConsultMyAccount(): void
    {
        $account = $this->requestJson('GET', '/api/me');

        $this->assertResponseIsSuccessful();
        $this->assertSame('prospector@solean-it.io', self::valueAt($account, 'contactDetails', 'email'));
        $this->assertSame('SOLEAN IT', self::valueAt($account, 'organization', 'legalIdentity', 'corporateName'));
    }

    public function testTheLinksOfferEveryChangeOfMyAccount(): void
    {
        $links = self::recordAt($this->requestJson('GET', '/api/me'), '_links');

        $this->assertSame(['href' => '/api/me', 'method' => 'GET'], $links['self']);
        $this->assertSame(['href' => '/api/me/name', 'method' => 'PATCH'], $links['changeMyName']);
        $this->assertSame(['href' => '/api/me/picture', 'method' => 'POST'], $links['changeMyPicture']);
        $this->assertSame(['href' => '/api/me/organization/logo', 'method' => 'POST'], $links['changeMyOrganizationLogo']);
        $this->assertSame(['href' => '/api/me/organization/address', 'method' => 'PATCH'], $links['relocateMyOrganization']);
    }

    public function testMyAccountOffersAManagerOfThePersonalDataEveryCreation(): void
    {
        $links = self::recordAt($this->requestJson('GET', '/api/me'), '_links');

        $this->assertSame(['href' => '/api/organizations', 'method' => 'POST'], $links['startProspecting']);
        $this->assertSame(['href' => '/api/contacts', 'method' => 'POST'], $links['collect']);
        $this->assertSame(['href' => '/api/campaigns', 'method' => 'POST'], $links['prepare']);
    }

    public function testMyAccountOffersAProspectorWithoutTheRightOnlyToStartProspecting(): void
    {
        $this->login($this->aMemberOfTheFixtures('prospector-without-the-right', Role::User, Role::Prospector));

        $links = self::recordAt($this->requestJson('GET', '/api/me'), '_links');

        $this->assertSame(['href' => '/api/organizations', 'method' => 'POST'], $links['startProspecting']);
        $this->assertArrayNotHasKey('collect', $links);
        $this->assertArrayNotHasKey('prepare', $links);
    }

    public function testMyAccountOffersAnAdministratorEveryCreation(): void
    {
        $this->login($this->aMemberOfTheFixtures('administrator', Role::Admin));

        $links = self::recordAt($this->requestJson('GET', '/api/me'), '_links');

        $this->assertSame(['startProspecting', 'collect', 'prepare'], array_values(array_intersect(array_keys($links), self::CREATIONS)));
    }

    public function testMyAccountOffersNoCreationToAMemberWhoDoesNotProspect(): void
    {
        $this->login($this->aMemberOfTheFixtures('personal-data-manager', Role::User, Role::PersonalData));

        $links = self::recordAt($this->requestJson('GET', '/api/me'), '_links');

        $this->assertSame([], array_values(array_intersect(array_keys($links), self::CREATIONS)));
    }

    public function testMyAccountLinksAManagerOfThePersonalDataEverySection(): void
    {
        $links = self::recordAt($this->requestJson('GET', '/api/me'), '_links');

        $this->assertSame([
            'dashboard' => ['href' => '/api/dashboard', 'method' => 'GET'],
            'organizations' => ['href' => '/api/organizations', 'method' => 'GET'],
            'contacts' => ['href' => '/api/contacts', 'method' => 'GET'],
            'calendar' => ['href' => '/api/me/calendar{?from,to,timeZone}', 'method' => 'GET', 'templated' => true],
            'campaigns' => ['href' => '/api/campaigns', 'method' => 'GET'],
            'toDos' => ['href' => '/api/me/to-dos', 'method' => 'GET'],
        ], array_intersect_key($links, array_flip(self::SECTIONS)));
    }

    public function testMyAccountLinksAProspectorWithoutTheRightNeitherTheCampaignsNorTheToDos(): void
    {
        $this->login($this->aMemberOfTheFixtures('prospector-without-the-right', Role::User, Role::Prospector));

        $links = self::recordAt($this->requestJson('GET', '/api/me'), '_links');

        $this->assertSame(['dashboard', 'organizations', 'contacts', 'calendar'], array_values(array_intersect(array_keys($links), self::SECTIONS)));
    }

    public function testMyAccountLinksNoSectionToAMemberWhoDoesNotProspect(): void
    {
        $this->login($this->aMemberOfTheFixtures('personal-data-manager', Role::User, Role::PersonalData));

        $links = self::recordAt($this->requestJson('GET', '/api/me'), '_links');

        $this->assertSame([], array_values(array_intersect(array_keys($links), self::SECTIONS)));
    }

    public function testMyAccountLinksAnAdministratorEverySection(): void
    {
        $this->login($this->aMemberOfTheFixtures('administrator', Role::Admin));

        $links = self::recordAt($this->requestJson('GET', '/api/me'), '_links');

        $this->assertSame(self::SECTIONS, array_values(array_intersect(array_keys($links), self::SECTIONS)));
    }

    public function testMyAccountGivesAManagerOfThePersonalDataEveryRecordsTemplate(): void
    {
        $links = self::recordAt($this->requestJson('GET', '/api/me'), '_links');

        $this->assertSame([
            'organization' => ['href' => '/api/organizations/{id}', 'method' => 'GET', 'templated' => true],
            'contact' => ['href' => '/api/contacts/{id}', 'method' => 'GET', 'templated' => true],
            'campaign' => ['href' => '/api/campaigns/{id}{?timeZone}', 'method' => 'GET', 'templated' => true],
        ], array_intersect_key($links, array_flip(self::RECORDS)));
    }

    public function testMyAccountGivesAProspectorWithoutTheRightNoCampaignsTemplate(): void
    {
        $this->login($this->aMemberOfTheFixtures('prospector-without-the-right', Role::User, Role::Prospector));

        $links = self::recordAt($this->requestJson('GET', '/api/me'), '_links');

        $this->assertSame(['organization', 'contact'], array_values(array_intersect(array_keys($links), self::RECORDS)));
    }

    public function testMyAccountGivesNoRecordsTemplateToAMemberWhoDoesNotProspect(): void
    {
        $this->login($this->aMemberOfTheFixtures('personal-data-manager', Role::User, Role::PersonalData));

        $links = self::recordAt($this->requestJson('GET', '/api/me'), '_links');

        $this->assertSame([], array_values(array_intersect(array_keys($links), self::RECORDS)));
    }

    public function testMyAccountGivesAnAdministratorEveryRecordsTemplate(): void
    {
        $this->login($this->aMemberOfTheFixtures('administrator', Role::Admin));

        $links = self::recordAt($this->requestJson('GET', '/api/me'), '_links');

        $this->assertSame(self::RECORDS, array_values(array_intersect(array_keys($links), self::RECORDS)));
    }

    public function testEachIntentionChangesOnlyItsPart(): void
    {
        $named = $this->requestJson('PATCH', '/api/me/name', ['firstName' => 'Ada', 'lastName' => 'Lovelace']);
        $this->assertResponseIsSuccessful();
        $this->assertSame(['firstName' => 'Ada', 'lastName' => 'Lovelace'], $named['name']);
        $this->assertSame('prospector@solean-it.io', self::valueAt($named, 'contactDetails', 'email'));

        $contacted = $this->requestJson('PATCH', '/api/me/contact-details', ['email' => 'ada@solean-it.io', 'phoneNumber' => null, 'language' => 'FR', 'links' => ['linkedin.com/in/ada-lovelace']]);
        $this->assertSame('ada@solean-it.io', self::valueAt($contacted, 'contactDetails', 'email'));
        $this->assertSame([['source' => 'linkedInProfile', 'identifier' => 'ada-lovelace', 'address' => 'https://linkedin.com/in/ada-lovelace']], self::valueAt($contacted, 'contactDetails', 'links'));
        $this->assertSame('Ada', self::valueAt($contacted, 'name', 'firstName'));

        $revised = $this->requestJson('PATCH', '/api/me/organization/legal-identity', ['corporateName' => 'SO-LEAN', 'form' => 'SARL', 'type' => null]);
        $this->assertSame('SO-LEAN', self::valueAt($revised, 'organization', 'legalIdentity', 'corporateName'));

        $relocated = $this->requestJson('PATCH', '/api/me/organization/address', ['street' => '1 place Kléber', 'postalCode' => '67000', 'city' => 'Strasbourg', 'country' => 'FR']);
        $this->assertSame(['street' => '1 place Kléber', 'postalCode' => '67000', 'city' => 'Strasbourg', 'country' => 'FR'], self::valueAt($relocated, 'organization', 'address'));
        $this->assertNull(self::valueAt($relocated, 'organization', 'location'), 'the geocoder of the tests answers nothing');
        $this->assertSame('SO-LEAN', self::valueAt($relocated, 'organization', 'legalIdentity', 'corporateName'));

        $erased = $this->requestJson('PATCH', '/api/me/organization/address', ['street' => null, 'postalCode' => null, 'city' => null, 'country' => null]);
        $this->assertNull(self::valueAt($erased, 'organization', 'address'));
    }

    public function testMyEmailCannotBeTheOneOfAColleagueButMayBeTheOneOfAnotherAccount(): void
    {
        $this->aPersonWithTheEmail('grace@solean-it.io', $this->accountOfTheFixtures());
        $this->aPersonWithTheEmail('linus@competitor.io', new AccountId(self::newIdentity()));

        $problem = $this->requestJson('PATCH', '/api/me/contact-details', ['email' => 'grace@solean-it.io', 'phoneNumber' => null, 'language' => null]);
        $this->assertResponseStatusCodeSame(422);
        $this->assertSame(['email'], $this->violatedFields($problem));

        $this->requestJson('PATCH', '/api/me/contact-details', ['email' => 'linus@competitor.io', 'phoneNumber' => null, 'language' => null]);
        $this->assertResponseIsSuccessful();
    }

    public function testChangeMyPictureAndMyOrganizationLogo(): void
    {
        $this->assertStringEndsWith('.png', self::stringAt($this->uploadImage('/api/me/picture'), 'picture', 'url'));
        $this->assertStringEndsWith('.png', self::stringAt($this->uploadImage('/api/me/organization/logo'), 'organization', 'logo', 'url'));
    }

    private function aPersonWithTheEmail(string $email, AccountId $account): void
    {
        self::service(PersonRepository::class)->save(Person::collect(new Gesture($account, new MemberId(self::newIdentity()), new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS)), new PersonId(self::newIdentity()), Purpose::Membership, new ContactCard(contactDetails: new ContactDetails(new Email($email)))));
    }
}
