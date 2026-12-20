<?php

declare(strict_types=1);

namespace Tests\App\Api;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Prospecter\Core\Accounts\Domain\Model\Role;
use Tests\App\Base\ApiTestCase;
use Tests\App\Base\ReadsResources;
use Tests\App\Double\InMemoryStorage;

#[Group('api')]
class AccountApiTest extends ApiTestCase
{
    use ReadsResources;

    /** The links of the creations my account may offer me. */
    private const array CREATIONS = ['startProspecting', 'collect', 'prepare'];

    /** The links of the sections my account may lead me to. */
    private const array SECTIONS = ['dashboard', 'organizations', 'contacts', 'calendar', 'campaigns', 'toDos', 'pipeline'];

    /** The templates of the records that my account no longer gives: the SPA reads a record by its typed path (ADR 0254). */
    private const array RECORDS = ['organization', 'contact', 'campaign'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->login();
    }

    public function testViewMyAccount(): void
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
            'calendar' => ['href' => '/api/me/calendar', 'method' => 'GET'],
            'campaigns' => ['href' => '/api/campaigns', 'method' => 'GET'],
            'toDos' => ['href' => '/api/me/to-dos', 'method' => 'GET'],
            'pipeline' => ['href' => '/api/pipeline', 'method' => 'GET'],
        ], array_intersect_key($links, array_flip(self::SECTIONS)));
    }

    public function testMyAccountLinksAProspectorWithoutTheRightNeitherTheCampaignsNorTheToDos(): void
    {
        $this->login($this->aMemberOfTheFixtures('prospector-without-the-right', Role::User, Role::Prospector));

        $links = self::recordAt($this->requestJson('GET', '/api/me'), '_links');

        $this->assertSame(['dashboard', 'organizations', 'contacts', 'calendar', 'pipeline'], array_values(array_intersect(array_keys($links), self::SECTIONS)));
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

    public function testMyAccountGivesNoRecordsTemplate(): void
    {
        $links = self::recordAt($this->requestJson('GET', '/api/me'), '_links');

        $this->assertSame([], array_values(array_intersect(array_keys($links), self::RECORDS)));
    }

    public function testEachIntentionChangesOnlyItsPart(): void
    {
        $named = $this->requestJson('PATCH', '/api/me/name', ['firstName' => 'Ada', 'lastName' => 'Lovelace']);
        $this->assertResponseIsSuccessful();
        $this->assertSame(['firstName' => 'Ada', 'lastName' => 'Lovelace'], $named['name']);
        $this->assertSame('prospector@solean-it.io', self::valueAt($named, 'contactDetails', 'email'));

        $contacted = $this->requestJson('PATCH', '/api/me/contact-details', ['email' => 'prospector@solean-it.io', 'phoneNumber' => null, 'language' => 'FR', 'links' => ['linkedin.com/in/ada-lovelace']]);
        $this->assertSame('FR', self::valueAt($contacted, 'contactDetails', 'language'));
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

    public function testMyEmailChangesOnlyOnceIVerifyTheNewOne(): void
    {
        $problem = $this->requestJson('PATCH', '/api/me/contact-details', ['email' => 'ada@solean-it.io', 'phoneNumber' => null, 'language' => null]);

        $this->assertResponseStatusCodeSame(422);
        $this->assertSame(['email', 'memberEmailVerifiedFirst'], [self::valueAt($problem, 'violations', 0, 'propertyPath'), self::valueAt($problem, 'reason')]);
        $this->assertSame('prospector@solean-it.io', self::valueAt($this->requestJson('GET', '/api/me'), 'contactDetails', 'email'));
    }

    public function testChangeMyPictureAndMyOrganizationLogo(): void
    {
        $this->signInAsAnAdministrator();

        $this->assertStringEndsWith('.png', self::stringAt($this->uploadImage('/api/me/picture'), 'picture', 'url'));
        $this->assertStringEndsWith('.png', self::stringAt($this->uploadImage('/api/me/organization/logo'), 'organization', 'logo', 'url'));
    }

    public function testRemoveMyOrganizationLogoAndItsFile(): void
    {
        $this->signInAsAnAdministrator();
        $logo = self::stringAt($this->uploadImage('/api/me/organization/logo'), 'organization', 'logo', 'url');

        $account = $this->requestJson('DELETE', '/api/me/organization/logo');

        $this->assertResponseIsSuccessful();
        $this->assertNull(self::valueAt($account, 'organization', 'logo'));
        $this->assertFalse(self::service(InMemoryStorage::class)->has($logo), 'removed from the storage');
    }

    public function testMyAccountOffersAnAdministratorToChangeTheLogoAndToRemoveItOnlyWhenTheOrganizationHasOne(): void
    {
        $this->signInAsAnAdministrator();
        $links = self::recordAt($this->requestJson('GET', '/api/me'), '_links');
        $this->assertSame(['href' => '/api/me/organization/logo', 'method' => 'POST'], $links['changeMyOrganizationLogo']);
        $this->assertArrayNotHasKey('removeMyOrganizationLogo', $links, 'no logo to remove');

        $withLogo = $this->uploadImage('/api/me/organization/logo');

        $this->assertSame(['href' => '/api/me/organization/logo', 'method' => 'DELETE'], self::valueAt($withLogo, '_links', 'removeMyOrganizationLogo'));
    }

    /**
     * @param list<Role> $roles
     */
    #[DataProvider('everyMemberButAnAdministrator')]
    public function testOnlyAnAdministratorChangesOrRemovesTheLogo(string $member, array $roles): void
    {
        $this->signInAsAnAdministrator();
        $this->uploadImage('/api/me/organization/logo');
        $this->login($this->aMemberOfTheFixtures($member, ...$roles));

        $links = self::recordAt($this->requestJson('GET', '/api/me'), '_links');
        $this->assertArrayNotHasKey('changeMyOrganizationLogo', $links);
        $this->assertArrayNotHasKey('removeMyOrganizationLogo', $links);

        $changed = $this->uploadImage('/api/me/organization/logo');
        $this->assertResponseStatusCodeSame(403);
        $this->assertSame('administratorsOnly', $changed['reason']);
        $this->assertSame('Only the account\'s administrators can change its logo', $changed['detail']);

        $removed = $this->requestJson('DELETE', '/api/me/organization/logo');
        $this->assertResponseStatusCodeSame(403);
        $this->assertSame('administratorsOnly', $removed['reason']);
        $this->assertSame('Only the account\'s administrators can remove its logo', $removed['detail']);
    }

    /**
     * @return iterable<string, array{string, list<Role>}>
     */
    public static function everyMemberButAnAdministrator(): iterable
    {
        yield 'a prospector managing the personal data' => ['prospector-with-the-right', [Role::User, Role::Prospector, Role::PersonalData]];
        yield 'a prospector without the right to manage personal data' => ['prospector-without-the-right', [Role::User, Role::Prospector]];
        yield 'a member who does not prospect' => ['member-who-does-not-prospect', [Role::User]];
    }

    public function testRemovingALogoMyOrganizationDoesNotHaveIsAConflict(): void
    {
        $this->signInAsAnAdministrator();

        $problem = $this->requestJson('DELETE', '/api/me/organization/logo');

        $this->assertResponseStatusCodeSame(409);
        $this->assertSame('noLogoToRemove', $problem['reason']);
        $this->assertSame(['logo'], $this->violatedFields($problem));
    }

    public function testAMemberWhoDoesNotAdministerTheAccountIsRefusedEvenWithoutALogo(): void
    {
        $this->login($this->aMemberOfTheFixtures('prospector', Role::User, Role::Prospector));

        $problem = $this->requestJson('DELETE', '/api/me/organization/logo');

        $this->assertResponseStatusCodeSame(403);
        $this->assertSame('administratorsOnly', $problem['reason']);
        $this->assertSame('Only the account\'s administrators can remove its logo', $problem['detail']);
    }

    public function testAnAdministratorRequiresASecondFactorOfEveryMember(): void
    {
        $this->signInAsAnAdministrator();
        $this->assertFalse($this->requestJson('GET', '/api/me')['twoFactorRequired'], 'not required at first');

        $account = $this->requestJson('PUT', '/api/me/two-factor-requirement');

        $this->assertResponseIsSuccessful();
        $this->assertTrue($account['twoFactorRequired']);
        $this->assertTrue($this->requestJson('GET', '/api/me')['twoFactorRequired']);
    }

    public function testAnAdministratorStopsRequiringASecondFactor(): void
    {
        $this->signInAsAnAdministrator();
        $this->turnTheAuthenticatorAppOnFor('administrator');
        $this->requestJson('PUT', '/api/me/two-factor-requirement');

        $account = $this->requestJson('DELETE', '/api/me/two-factor-requirement');

        $this->assertResponseIsSuccessful();
        $this->assertFalse($account['twoFactorRequired']);
        $this->assertFalse($this->requestJson('GET', '/api/me')['twoFactorRequired']);
    }

    public function testMyAccountOffersAnAdministratorToRequireASecondFactorAndToStopRequiringIt(): void
    {
        $this->signInAsAnAdministrator();

        $links = self::recordAt($this->requestJson('GET', '/api/me'), '_links');

        $this->assertSame(['href' => '/api/me/two-factor-requirement', 'method' => 'PUT'], $links['requireTwoFactor']);
        $this->assertSame(['href' => '/api/me/two-factor-requirement', 'method' => 'DELETE'], $links['stopRequiringTwoFactor']);
    }

    /**
     * @param list<Role> $roles
     */
    #[DataProvider('everyMemberButAnAdministrator')]
    public function testOnlyAnAdministratorRequiresASecondFactor(string $member, array $roles): void
    {
        $this->login($this->aMemberOfTheFixtures($member, ...$roles));
        $this->assertArrayNotHasKey('requireTwoFactor', self::recordAt($this->requestJson('GET', '/api/me'), '_links'));

        $problem = $this->requestJson('PUT', '/api/me/two-factor-requirement');

        $this->assertResponseStatusCodeSame(403);
        $this->assertSame('administratorsOnly', $problem['reason']);
        $this->assertSame('Only the account\'s administrators can require two-factor authentication', $problem['detail']);
        $this->assertFalse($this->requestJson('GET', '/api/me')['twoFactorRequired']);
    }

    /**
     * @param list<Role> $roles
     */
    #[DataProvider('everyMemberButAnAdministrator')]
    public function testOnlyAnAdministratorStopsRequiringASecondFactor(string $member, array $roles): void
    {
        $this->signInAsAnAdministrator();
        $this->requestJson('PUT', '/api/me/two-factor-requirement');
        $this->login($this->aMemberOfTheFixtures($member, ...$roles));
        $this->turnTheAuthenticatorAppOnFor($member);
        $this->assertArrayNotHasKey('stopRequiringTwoFactor', self::recordAt($this->requestJson('GET', '/api/me'), '_links'));

        $problem = $this->requestJson('DELETE', '/api/me/two-factor-requirement');

        $this->assertResponseStatusCodeSame(403);
        $this->assertSame('administratorsOnly', $problem['reason']);
        $this->assertSame('Only the account\'s administrators can stop requiring two-factor authentication', $problem['detail']);
        $this->assertTrue($this->requestJson('GET', '/api/me')['twoFactorRequired']);
    }

    private function signInAsAnAdministrator(): void
    {
        $this->login($this->aMemberOfTheFixtures('administrator', Role::User, Role::Prospector, Role::Admin));
    }
}
