<?php

declare(strict_types=1);

namespace Tests\App\Prospecting;

use Prospecter\Core\Prospecting\Application\Port\IdentifiedOrganizationsRetriever;
use Prospecter\Core\Prospecting\Contract\Service\IdentifyOrganizations\CandidateResponse;
use Prospecter\Core\Prospecting\Contract\Service\IdentifyOrganizations\IdentificationResponse;
use Prospecter\Core\Prospecting\Contract\Service\IdentifyOrganizations\OrganizationClues;
use Prospecter\Core\Prospecting\Domain\Model\Organization;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Model\Prospector;
use Prospecter\Core\Prospecting\Domain\Model\StartingPoint;
use Prospecter\Core\Prospecting\Domain\Model\WebPresence;
use Prospecter\Core\Prospecting\Domain\Model\Website;
use Prospecter\Core\Prospecting\Domain\Repository\OrganizationRepository;
use Prospecter\Core\SharedKernel\Domain\Company\LegalIdentity;
use Prospecter\Core\SharedKernel\Domain\Company\Siret;
use Prospecter\Core\SharedKernel\Domain\Contact\Address;
use Prospecter\Core\SharedKernel\Domain\Contact\ContactDetails;
use Prospecter\Core\SharedKernel\Domain\Contact\Email;
use Prospecter\Core\SharedKernel\Domain\Gesture\Gesture;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Prospecter\Core\SharedKernel\Domain\Link\Designated;
use Prospecter\Core\SharedKernel\Domain\Link\ExternalReferences;
use Tests\App\Base\ApiTestCase;

/**
 * The organizations of an account that some clues may designate, read in the reservations and the search indexes
 * the repository writes, without restoring them (ADR 0088).
 */
class DynamoIdentifiedOrganizationsRetrieverTest extends ApiTestCase
{
    private const string SIRET = '55210055400013';
    private const string PAGE = 'https://www.linkedin.com/company/acme-corp';

    public function testASiretDesignatesTheOrganizationOfTheAccountHavingIt(): void
    {
        $prospector = self::aProspector();
        $acme = $this->prospect($prospector, new LegalIdentity('ACME', siret: new Siret(self::SIRET)));

        $this->assertEquals([IdentificationResponse::known(new CandidateResponse($acme->id()->value, 'ACME'))], $this->identified($prospector, new OrganizationClues(siret: self::SIRET)));
    }

    public function testALinkDesignatesTheOrganizationOfTheAccountHoldingIt(): void
    {
        $prospector = self::aProspector();
        $acme = $this->prospect($prospector, new LegalIdentity('ACME'));
        $this->changeContactDetails($acme, $prospector, ExternalReferences::designating([self::PAGE], Designated::Organization));

        $this->assertEquals([IdentificationResponse::known(new CandidateResponse($acme->id()->value, 'ACME'))], $this->identified($prospector, new OrganizationClues(links: [self::PAGE])));
    }

    public function testTheDomainOfAWebsiteDesignatesTheOrganizationOfTheAccountHavingIt(): void
    {
        $prospector = self::aProspector();
        $acme = $this->prospect($prospector, new LegalIdentity('ACME'));
        $this->changeContactDetails($acme, $prospector, ExternalReferences::none(), new Website('https://www.acme.test'));

        $this->assertEquals([IdentificationResponse::known(new CandidateResponse($acme->id()->value, 'ACME'))], $this->identified($prospector, new OrganizationClues(website: 'http://acme.test/contact')));
    }

    public function testAnEmailDesignatesTheOrganizationOfTheAccountHavingIt(): void
    {
        $prospector = self::aProspector();
        $acme = $this->prospect($prospector, new LegalIdentity('ACME'), new ContactDetails(new Email('contact@acme.test')));

        $this->assertEquals([IdentificationResponse::known(new CandidateResponse($acme->id()->value, 'ACME'))], $this->identified($prospector, new OrganizationClues(emails: ['contact@acme.test'])));
    }

    public function testTheDomainOfAStaffEmailDesignatesTheOrganizationWhoseWebsiteHasIt(): void
    {
        $prospector = self::aProspector();
        $acme = $this->prospect($prospector, new LegalIdentity('ACME'));
        $this->changeContactDetails($acme, $prospector, ExternalReferences::none(), new Website('https://www.acme.test'));

        $this->assertEquals([IdentificationResponse::known(new CandidateResponse($acme->id()->value, 'ACME'))], $this->identified($prospector, new OrganizationClues(emails: ['jean.dupont@acme.test'])));
    }

    public function testTheKeyOfAnOrganizationOfAnotherAccountDesignatesNone(): void
    {
        $this->prospect(self::aProspector(), new LegalIdentity('ACME', siret: new Siret(self::SIRET)));

        $this->assertEquals([IdentificationResponse::new()], $this->identified(self::aProspector(), new OrganizationClues(siret: self::SIRET)));
    }

    public function testTheKeysDesignateEachOrganizationOnceTheSurestFirstNamedByItsEmailWithoutAName(): void
    {
        $prospector = self::aProspector();
        $globex = $this->prospect($prospector, new LegalIdentity(), new ContactDetails(new Email('contact@globex.test')));
        $this->changeContactDetails($globex, $prospector, ExternalReferences::none(), new Website('https://www.globex.test'), new Email('contact@globex.test'));
        $acme = $this->prospect($prospector, new LegalIdentity('ACME', 'SAS', siret: new Siret(self::SIRET)));
        $this->changeContactDetails($acme, $prospector, ExternalReferences::designating([self::PAGE], Designated::Organization));

        $identified = $this->identified($prospector, new OrganizationClues(siret: self::SIRET, links: [self::PAGE], website: 'https://globex.test'));

        $this->assertEquals([IdentificationResponse::toConfirm([new CandidateResponse($acme->id()->value, 'ACME SAS'), new CandidateResponse($globex->id()->value, 'contact@globex.test')])], $identified);
    }

    public function testWithoutAKeyTheOrganizationsOfTheAccountNamedAlikeAreToConfirmThoseOfTheCityFirst(): void
    {
        $prospector = self::aProspector();
        $lyon = $this->prospect($prospector, new LegalIdentity('Acme', 'SARL'), address: new Address(city: 'Lyon'));
        $paris = $this->prospect($prospector, new LegalIdentity('Acmé', 'SA'), address: new Address(city: 'Paris'));
        $this->prospect($prospector, new LegalIdentity('Acme Industries'));
        $this->prospect(self::aProspector(), new LegalIdentity('Acme'), address: new Address(city: 'Lyon'));

        $identified = $this->identified($prospector, new OrganizationClues(name: 'ACME s.a.s', city: 'lyon'));

        $this->assertEquals([IdentificationResponse::toConfirm([new CandidateResponse($lyon->id()->value, 'Acme SARL'), new CandidateResponse($paris->id()->value, 'Acmé SA')])], $identified);
    }

    /**
     * @return list<IdentificationResponse>
     */
    private function identified(Prospector $prospector, OrganizationClues ...$clues): array
    {
        return self::service(IdentifiedOrganizationsRetriever::class)->identifiedBy($prospector->accountId, array_values($clues))->published();
    }

    private static function aProspector(): Prospector
    {
        return new Prospector(new MemberId(self::newIdentity()), new AccountId(self::newIdentity()));
    }

    private function prospect(Prospector $prospector, LegalIdentity $legalIdentity, ContactDetails $contactDetails = new ContactDetails(), ?Address $address = null): Organization
    {
        $organization = Organization::prospectedBy(new Gesture($prospector->accountId, $prospector->id, new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS)), new OrganizationId(self::newIdentity()), new StartingPoint($legalIdentity, $contactDetails, address: $address));
        self::service(OrganizationRepository::class)->save($organization);

        return $organization;
    }

    private function changeContactDetails(Organization $organization, Prospector $prospector, ExternalReferences $references, ?Website $website = null, ?Email $email = null): void
    {
        $organization->changeContactDetails(new ContactDetails($email), new WebPresence($references, $website), $prospector->id, new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS));
        self::service(OrganizationRepository::class)->save($organization);
    }
}
