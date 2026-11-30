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
 * The establishments of the directory of the companies an organization may be, asked to its double (ADR 0092).
 */
#[Group('api')]
class EstablishmentsApiTest extends ApiTestCase
{
    use ReadsResources;

    private const array ACME_COMPANY = [
        'siren' => '552100554',
        'nom_complet' => 'ACME',
        'matching_etablissements' => [['siret' => '55210055400021', 'adresse' => '17 RUE DOCTEUR BOUCHUT 69003 LYON', 'commune' => '69383', 'activite_principale' => '62.02A', 'etat_administratif' => 'F']],
    ];

    private const array ACME_IN_LYON = [
        'siret' => '55210055400021',
        'name' => 'ACME',
        'address' => '17 RUE DOCTEUR BOUCHUT 69003 LYON',
        'activity' => '62.02A',
        'closed' => true,
        'street' => '17 RUE DOCTEUR BOUCHUT 69003 LYON',
        'postalCode' => null,
        'city' => null,
        'country' => 'FR',
    ];

    private const array SAFRAN_COMPANY = [
        'siren' => '562082130',
        'nom_complet' => 'SAFRAN',
        'matching_etablissements' => [['siret' => '56208213000013', 'adresse' => '2 BOULEVARD DU GENERAL MARTIAL VALIN 75015 PARIS', 'code_postal' => '75015', 'libelle_commune' => 'PARIS', 'commune' => '75115', 'activite_principale' => '70.10Z', 'etat_administratif' => 'A']],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->login();
    }

    public function testTheDirectoryProposesTheEstablishmentsOfTheOrganization(): void
    {
        $id = $this->anOrganizationOfTheAccount('ACME');
        $this->outsideServices()->directoryLists(self::ACME_COMPANY);

        $proposed = $this->requestJson('GET', '/api/organizations/'.$id.'/establishments');

        $this->assertResponseIsSuccessful();
        $this->assertSame(['establishments' => [self::ACME_IN_LYON]], $proposed);
    }

    public function testTheOrganizationLeadsToItsEstablishmentsWhereItsIdentityIsRevised(): void
    {
        $id = $this->anOrganizationOfTheAccount('ACME');

        $organization = $this->requestJson('GET', '/api/organizations/'.$id);

        $this->assertSame('/api/organizations/'.$id.'/establishments', self::valueAt($organization, '_links', 'searchEstablishments', 'href'));
    }

    public function testTheDirectoryOutOfReachIsToTryAgainLater(): void
    {
        $id = $this->anOrganizationOfTheAccount('ACME');

        $problem = $this->requestJson('GET', '/api/organizations/'.$id.'/establishments');

        $this->assertResponseStatusCodeSame(503);
        $this->assertSame('directoryUnreachable', $problem['reason']);
    }

    public function testTheDirectoryProposesTheEstablishmentsOfTheNameSearched(): void
    {
        $this->outsideServices()->directoryLists(self::SAFRAN_COMPANY);

        $proposed = $this->requestJson('GET', '/api/establishments?name=Safran');

        $this->assertResponseIsSuccessful();
        $this->assertSame(['establishments' => [[
            'siret' => '56208213000013',
            'name' => 'SAFRAN',
            'address' => '2 BOULEVARD DU GENERAL MARTIAL VALIN 75015 PARIS',
            'activity' => '70.10Z',
            'closed' => false,
            'street' => '2 BOULEVARD DU GENERAL MARTIAL VALIN',
            'postalCode' => '75015',
            'city' => 'PARIS',
            'country' => 'FR',
        ]]], $proposed);
        $this->assertSame(['Safran'], $this->outsideServices()->directorySearches);
    }

    public function testTheDirectoryIsSearchedByAName(): void
    {
        $problem = $this->requestJson('GET', '/api/establishments');

        $this->assertResponseStatusCodeSame(422);
        $this->assertSame(['name'], $this->violatedFields($problem));
    }

    public function testANameTooLongIsRefusedWithoutSearchingTheDirectory(): void
    {
        $problem = $this->requestJson('GET', '/api/establishments?name='.str_repeat('a', 151));

        $this->assertResponseStatusCodeSame(422);
        $this->assertSame(['name'], $this->violatedFields($problem));
        $this->assertSame([], $this->outsideServices()->directorySearches);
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
