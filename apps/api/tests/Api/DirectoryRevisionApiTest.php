<?php

declare(strict_types=1);

namespace Tests\App\Api;

use PHPUnit\Framework\Attributes\Group;
use Tests\App\Base\ApiTestCase;
use Tests\App\Base\ReadsResources;

/**
 * The fields a member takes from the company directory, with the values the screen showed.
 */
#[Group('api')]
class DirectoryRevisionApiTest extends ApiTestCase
{
    use ReadsResources;

    private string $safran;

    protected function setUp(): void
    {
        parent::setUp();
        $this->login();
        $this->safran = self::stringAt($this->requestJson('POST', '/api/organizations', ['legalIdentity' => ['corporateName' => 'Safran', 'type' => 'client']]), 'id');
    }

    public function testTheOrganizationLeadsToItsRevisionFromTheDirectory(): void
    {
        $organization = $this->requestJson('GET', '/api/organizations/'.$this->safran);

        $this->assertSame('/api/organizations/'.$this->safran.'/directory-revision', self::valueAt($organization, '_links', 'reviseFromDirectory', 'href'));
    }

    public function testTheFieldsChosenAreTakenAndTheOthersKept(): void
    {
        $organization = $this->requestJson('POST', '/api/organizations/'.$this->safran.'/directory-revision', [
            'corporateName' => 'SAFRAN',
            'form' => 'SA',
            'siret' => '56208213000013',
            'address' => ['street' => '2 BOULEVARD DU GENERAL MARTIAL VALIN', 'postalCode' => '75015', 'city' => 'PARIS', 'country' => 'FR'],
        ]);

        $this->assertResponseIsSuccessful();
        $this->assertSame(['corporateName' => 'SAFRAN', 'form' => 'SA', 'type' => 'client', 'siret' => '56208213000013'], self::recordAt($organization, 'legalIdentity'));
        $this->assertSame(['street' => '2 BOULEVARD DU GENERAL MARTIAL VALIN', 'postalCode' => '75015', 'city' => 'PARIS', 'country' => 'FR'], self::recordAt($organization, 'address'));
    }
}
