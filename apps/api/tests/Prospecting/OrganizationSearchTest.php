<?php

declare(strict_types=1);

namespace Tests\App\Prospecting;

use App\Prospecting\Persistence\DynamoOrganizationRepository;
use App\Shared\Typed;
use PHPUnit\Framework\Attributes\Group;
use Tests\App\Base\ApiTestCase;
use Tests\App\Base\ReadsResources;

/**
 * An organization is found by the beginning of its corporate name, email or city, or of its contacts' names,
 * read in its table's search indexes (ADR 0071).
 */
#[Group('api')]
class OrganizationSearchTest extends ApiTestCase
{
    use ReadsResources;

    protected function setUp(): void
    {
        parent::setUp();
        $this->login();
    }

    public function testTheOrganizationsOfTheDemonstrationAreFound(): void
    {
        $this->assertSame(['Babbage & Co SAS'], $this->found('babb'));
        $this->assertSame(['Babbage & Co SAS'], $this->found('contact@bab'));
    }

    public function testAnOrganizationIsFoundByTheBeginningOfItsNameWithoutAccentsSpacesNorPunctuation(): void
    {
        $this->requestJson('POST', '/api/organizations', ['legalIdentity' => ['corporateName' => 'Société Générale d\'Électricité']]);
        $this->requestJson('POST', '/api/organizations', ['legalIdentity' => ['corporateName' => 'Globex']]);

        $this->assertSame(['Société Générale d\'Électricité'], $this->found('SOCIETE gen'));
        $this->assertSame([], $this->found('generale'));
    }

    public function testAnOrganizationIsFoundByTheBeginningOfItsCity(): void
    {
        $this->requestJson('POST', '/api/organizations', ['legalIdentity' => ['corporateName' => 'Kuhn'], 'address' => ['city' => 'Saverne']]);

        $this->assertSame(['Kuhn'], $this->found('saver'));
    }

    public function testAnOrganizationIsFoundByTheBeginningOfItsContactsNames(): void
    {
        $safran = self::stringAt($this->requestJson('POST', '/api/organizations', ['legalIdentity' => ['corporateName' => 'Safran']]), 'id');
        $this->requestJson('POST', '/api/contacts', ['name' => ['firstName' => 'Nicolas', 'lastName' => 'Bonnet'], 'organizationIds' => [$safran]]);

        $this->assertSame(['Safran'], $this->found('bonn'));
    }

    public function testAnOrganizationFoundByItsContactsNamesThem(): void
    {
        $safran = self::stringAt($this->requestJson('POST', '/api/organizations', ['legalIdentity' => ['corporateName' => 'Safran']]), 'id');
        $bonnet = self::stringAt($this->requestJson('POST', '/api/contacts', ['name' => ['firstName' => 'Nicolas', 'lastName' => 'Bonnet'], 'organizationIds' => [$safran]]), 'id');
        $this->requestJson('POST', '/api/contacts', ['name' => ['firstName' => 'Ada', 'lastName' => 'Lovelace'], 'organizationIds' => [$safran]]);

        $found = self::records(self::valueAt($this->requestJson('GET', '/api/organizations?q=bonn'), 'items'));

        $this->assertSame([['id' => $bonnet, 'firstName' => 'Nicolas', 'lastName' => 'Bonnet']], self::valueAt($found[0] ?? [], 'contactsFound'));
    }

    public function testAMemberWithoutTheRightToManagePersonalDataDoesNotFindAnOrganizationByItsContacts(): void
    {
        $safran = self::stringAt($this->requestJson('POST', '/api/organizations', ['legalIdentity' => ['corporateName' => 'Safran']]), 'id');
        $this->requestJson('POST', '/api/contacts', ['name' => ['firstName' => 'Nicolas', 'lastName' => 'Bonnet'], 'organizationIds' => [$safran]]);

        $this->login('assistant-user');

        $this->assertSame([], $this->found('bonn'));
    }

    public function testAnOrganizationFoundByItsOwnKeysNamesNoContact(): void
    {
        $this->requestJson('POST', '/api/organizations', ['legalIdentity' => ['corporateName' => 'Kuhn']]);

        $found = self::records(self::valueAt($this->requestJson('GET', '/api/organizations?q=kuhn'), 'items'));

        $this->assertSame([], self::valueAt($found[0] ?? [], 'contactsFound'));
    }

    public function testAnOrganizationThatLeavesItsCityIsNoLongerFoundByIt(): void
    {
        $id = self::stringAt($this->requestJson('POST', '/api/organizations', ['legalIdentity' => ['corporateName' => 'Kuhn'], 'address' => ['city' => 'Saverne']]), 'id');

        $this->requestJson('PATCH', '/api/organizations/'.$id.'/address', []);

        $this->assertSame([], $this->found('saver'));
    }

    public function testAnOrganizationNoLongerProspectedIsNotFoundByItsCity(): void
    {
        $id = self::stringAt($this->requestJson('POST', '/api/organizations', ['legalIdentity' => ['corporateName' => 'Kuhn'], 'address' => ['city' => 'Saverne']]), 'id');

        $this->requestJson('DELETE', '/api/organizations/'.$id);

        $this->assertSame([], self::tableOf('prospecting')->query('ORGANIZATION#'.$id));
    }

    public function testTheOrganizationsFoundComeNewestFirstAfterTheCursor(): void
    {
        $ids = array_map(fn (string $name): string => self::stringAt($this->requestJson('POST', '/api/organizations', ['legalIdentity' => ['corporateName' => $name]]), 'id'), ['Acme 1', 'Acme 2', 'Acme 3']);

        $this->assertSame(['Acme 3', 'Acme 2', 'Acme 1'], $this->found('acme'));
        $this->assertSame(['Acme 2', 'Acme 1'], self::namesOf($this->requestJson('GET', '/api/organizations?q=acme&after='.$ids[2])));
    }

    public function testARenamedOrganizationIsFoundByItsNewNameOnly(): void
    {
        $id = self::stringAt($this->requestJson('POST', '/api/organizations', ['legalIdentity' => ['corporateName' => 'Initech']]), 'id');

        $this->requestJson('PATCH', '/api/organizations/'.$id.'/legal-identity', ['corporateName' => 'Umbrella', 'form' => null, 'type' => null]);

        $this->assertSame(['Umbrella'], $this->found('umbr'));
        $this->assertSame([], $this->found('initech'));
    }

    public function testAnOrganizationNoLongerProspectedIsNotFound(): void
    {
        $id = self::stringAt($this->requestJson('POST', '/api/organizations', ['legalIdentity' => ['corporateName' => 'Initech']]), 'id');

        $this->requestJson('DELETE', '/api/organizations/'.$id);

        $this->assertSame([], $this->found('initech'));
    }

    public function testTheKeysAreWrittenAgainAndTheFormerSearchForgotten(): void
    {
        $table = self::tableOf('prospecting');
        $table->batch([['PK' => 'TOKEN#former#b', 'SK' => 'subject'], ['PK' => 'TOKENS#subject', 'SK' => 'TOKENS']]);

        $written = self::service(DynamoOrganizationRepository::class)->writeTheKeysAgain();

        $this->assertSame(1, $written);
        $this->assertSame([], $table->scan('TOKEN'));
        $this->assertSame(['Babbage & Co SAS'], $this->found('babb'));
    }

    public function testTheKeysOfTheCitiesAreWrittenAgain(): void
    {
        $id = self::stringAt($this->requestJson('POST', '/api/organizations', ['legalIdentity' => ['corporateName' => 'Kuhn'], 'address' => ['city' => 'Saverne']]), 'id');
        $table = self::tableOf('prospecting');
        $table->batch([], [['ORGANIZATION#'.$id, 'CITY']]);

        $written = self::service(DynamoOrganizationRepository::class)->writeTheKeysAgain();

        $this->assertSame(2, $written);
        $this->assertSame(['Kuhn'], $this->found('saver'));
    }

    /**
     * @return list<string> the names of the organizations found
     */
    private function found(string $search): array
    {
        return self::namesOf($this->requestJson('GET', '/api/organizations?q='.urlencode($search)));
    }

    /**
     * @param array<string, mixed> $page
     *
     * @return list<string>
     */
    private static function namesOf(array $page): array
    {
        return Typed::strings(array_column(self::records(self::valueAt($page, 'items')), 'name'));
    }
}
