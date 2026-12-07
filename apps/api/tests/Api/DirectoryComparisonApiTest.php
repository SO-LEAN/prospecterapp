<?php

declare(strict_types=1);

namespace Tests\App\Api;

use PHPUnit\Framework\Attributes\Group;
use Prospecter\Core\Prospecting\Domain\Model\Organization;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Model\Prospector;
use Prospecter\Core\Prospecting\Domain\Model\StartingPoint;
use Prospecter\Core\Prospecting\Domain\Repository\OrganizationRepository;
use Prospecter\Core\SharedKernel\Domain\Company\LegalIdentity;
use Prospecter\Core\SharedKernel\Domain\Contact\ContactDetails;
use Prospecter\Core\SharedKernel\Domain\Gesture\Gesture;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Tests\App\Base\ApiTestCase;
use Tests\App\Base\ReadsResources;
use Tests\App\Double\OutsideServices;

/**
 * An organization compared with its establishment in the directory of the companies, asked to its double (ADR 0092).
 */
#[Group('api')]
class DirectoryComparisonApiTest extends ApiTestCase
{
    use ReadsResources;

    private const array SAFRAN_COMPANY = [
        'siren' => '562082130',
        'nom_complet' => 'SAFRAN',
        'nature_juridique' => '5599',
        'matching_etablissements' => [['siret' => '56208213000013', 'adresse' => '2 BOULEVARD DU GENERAL MARTIAL VALIN 75015 PARIS', 'code_postal' => '75015', 'libelle_commune' => 'PARIS', 'commune' => '75115', 'activite_principale' => '70.10Z', 'etat_administratif' => 'A']],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->login();
    }

    public function testTheOrganizationIsComparedWithTheEstablishmentChosen(): void
    {
        $id = $this->anOrganizationOfTheAccount('Safran');
        $this->outsideServices()->directoryLists(self::SAFRAN_COMPANY);

        $comparison = $this->requestJson('GET', '/api/organizations/'.$id.'/directory-comparison?siret=56208213000013');

        $this->assertResponseIsSuccessful();
        $this->assertSame([
            'establishment' => [
                'siret' => '56208213000013',
                'name' => 'SAFRAN',
                'address' => '2 BOULEVARD DU GENERAL MARTIAL VALIN 75015 PARIS',
                'activity' => '70.10Z',
                'closed' => false,
                'street' => '2 BOULEVARD DU GENERAL MARTIAL VALIN',
                'postalCode' => '75015',
                'city' => 'PARIS',
                'country' => 'FR',
            ],
            'fields' => [
                ['field' => 'corporateName', 'inProspecter' => 'Safran', 'inDirectory' => 'SAFRAN', 'difference' => 'caseOnly'],
                ['field' => 'legalForm', 'inProspecter' => null, 'inDirectory' => 'SA', 'difference' => 'toAdd'],
                ['field' => 'siret', 'inProspecter' => null, 'inDirectory' => '56208213000013', 'difference' => 'toAdd'],
                ['field' => 'address', 'inProspecter' => null, 'inDirectory' => '2 BOULEVARD DU GENERAL MARTIAL VALIN 75015 PARIS', 'difference' => 'toAdd'],
            ],
        ], $comparison);
    }

    public function testTheOrganizationLeadsToItsComparisonWithTheDirectory(): void
    {
        $id = $this->anOrganizationOfTheAccount('Safran');

        $organization = $this->requestJson('GET', '/api/organizations/'.$id);

        $this->assertSame('/api/organizations/'.$id.'/directory-comparison', self::valueAt($organization, '_links', 'compareWithDirectory', 'href'));
    }

    public function testTheDirectoryOutOfReachIsToTryAgainLater(): void
    {
        $id = $this->anOrganizationOfTheAccount('Safran');

        $problem = $this->requestJson('GET', '/api/organizations/'.$id.'/directory-comparison?siret=56208213000013');

        $this->assertResponseStatusCodeSame(503);
        $this->assertSame('directoryUnreachable', $problem['reason']);
    }

    /**
     * Saved without a request: the double of the directory, told what to answer, keeps it for the first request of the
     * test only, the kernel resetting it when it boots again for the next one.
     */
    private function anOrganizationOfTheAccount(string $corporateName): string
    {
        $prospector = new Prospector(new MemberId($this->memberIdOf('prospector-user')), $this->accountOfTheFixtures());
        $organization = Organization::prospectedBy(new Gesture($prospector->accountId, $prospector->id, new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS)), new OrganizationId(self::newIdentity()), new StartingPoint(new LegalIdentity($corporateName), new ContactDetails()));
        self::service(OrganizationRepository::class)->save($organization);

        return $organization->id()->value;
    }

    private function outsideServices(): OutsideServices
    {
        return self::service(OutsideServices::class);
    }
}
