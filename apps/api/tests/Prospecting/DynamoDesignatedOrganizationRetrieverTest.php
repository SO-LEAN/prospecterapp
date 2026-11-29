<?php

declare(strict_types=1);

namespace Tests\App\Prospecting;

use Prospecter\Core\Prospecting\Application\Port\DesignatedOrganizationRetriever;
use Prospecter\Core\Prospecting\Contract\Service\IdentifyOrganizations\CandidateResponse;
use Prospecter\Core\Prospecting\Domain\Model\Organization;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Model\Prospector;
use Prospecter\Core\Prospecting\Domain\Model\StartingPoint;
use Prospecter\Core\Prospecting\Domain\Model\WebPresence;
use Prospecter\Core\Prospecting\Domain\Model\Website;
use Prospecter\Core\Prospecting\Domain\Repository\OrganizationRepository;
use Prospecter\Core\SharedKernel\Domain\Company\LegalIdentity;
use Prospecter\Core\SharedKernel\Domain\Company\Siret;
use Prospecter\Core\SharedKernel\Domain\Contact\ContactDetails;
use Prospecter\Core\SharedKernel\Domain\Contact\Email;
use Prospecter\Core\SharedKernel\Domain\Gesture\Gesture;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Prospecter\Core\SharedKernel\Domain\Link\Designated;
use Prospecter\Core\SharedKernel\Domain\Link\ExternalReference;
use Prospecter\Core\SharedKernel\Domain\Link\ExternalReferences;
use Tests\App\Base\ApiTestCase;

/**
 * The organization of an account a key designates, read in the reservations the repository writes, without
 * restoring it (ADR 0088).
 */
class DynamoDesignatedOrganizationRetrieverTest extends ApiTestCase
{
    private const string SIRET = '55210055400013';
    private const string PAGE = 'https://www.linkedin.com/company/acme-corp';

    public function testASiretDesignatesTheOrganizationOfTheAccountHavingIt(): void
    {
        $prospector = self::aProspector();
        $acme = $this->prospect($prospector, new LegalIdentity('ACME', siret: new Siret(self::SIRET)));

        $this->assertSame($acme->id()->value, $this->retriever()->withSiret($prospector->accountId, new Siret(self::SIRET))?->value);
    }

    public function testALinkDesignatesTheOrganizationOfTheAccountHoldingIt(): void
    {
        $prospector = self::aProspector();
        $acme = $this->prospect($prospector, new LegalIdentity('ACME'));
        $this->changeContactDetails($acme, $prospector, ExternalReferences::designating([self::PAGE], Designated::Organization));

        $this->assertSame($acme->id()->value, $this->retriever()->withReference($prospector->accountId, ExternalReference::designating(self::PAGE, Designated::Organization))?->value);
    }

    public function testTheDomainOfAWebsiteDesignatesTheOrganizationOfTheAccountHavingIt(): void
    {
        $prospector = self::aProspector();
        $acme = $this->prospect($prospector, new LegalIdentity('ACME'));
        $this->changeContactDetails($acme, $prospector, ExternalReferences::none(), new Website('https://www.acme.test'));

        $this->assertSame($acme->id()->value, $this->retriever()->withWebsiteDomain($prospector->accountId, 'acme.test')?->value);
    }

    public function testAnEmailDesignatesTheOrganizationOfTheAccountHavingIt(): void
    {
        $prospector = self::aProspector();
        $acme = $this->prospect($prospector, new LegalIdentity('ACME'), new ContactDetails(new Email('contact@acme.test')));

        $this->assertSame($acme->id()->value, $this->retriever()->withEmail($prospector->accountId, new Email('contact@acme.test'))?->value);
    }

    public function testTheKeyOfAnOrganizationOfAnotherAccountDesignatesNone(): void
    {
        $this->prospect(self::aProspector(), new LegalIdentity('ACME', siret: new Siret(self::SIRET)));

        $this->assertNull($this->retriever()->withSiret(self::aProspector()->accountId, new Siret(self::SIRET)));
    }

    public function testTheOrganizationsAreNamedInTheOrderOfTheirIds(): void
    {
        $prospector = self::aProspector();
        $acme = $this->prospect($prospector, new LegalIdentity('ACME', 'SAS'));
        $globex = $this->prospect($prospector, new LegalIdentity(), new ContactDetails(new Email('contact@globex.test')));

        $named = $this->retriever()->named([$globex->id(), new OrganizationId(self::newIdentity()), $acme->id()]);

        $this->assertEquals([new CandidateResponse($globex->id()->value, 'contact@globex.test'), new CandidateResponse($acme->id()->value, 'ACME SAS')], $named);
    }

    private function retriever(): DesignatedOrganizationRetriever
    {
        return self::service(DesignatedOrganizationRetriever::class);
    }

    private static function aProspector(): Prospector
    {
        return new Prospector(new MemberId(self::newIdentity()), new AccountId(self::newIdentity()));
    }

    private function prospect(Prospector $prospector, LegalIdentity $legalIdentity, ContactDetails $contactDetails = new ContactDetails()): Organization
    {
        $organization = Organization::prospectedBy(new Gesture($prospector->accountId, $prospector->id, new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS)), new OrganizationId(self::newIdentity()), new StartingPoint($legalIdentity, $contactDetails));
        self::service(OrganizationRepository::class)->save($organization);

        return $organization;
    }

    private function changeContactDetails(Organization $organization, Prospector $prospector, ExternalReferences $references, ?Website $website = null): void
    {
        $organization->changeContactDetails(new ContactDetails(), new WebPresence($references, $website), $prospector->id, new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS));
        self::service(OrganizationRepository::class)->save($organization);
    }
}
