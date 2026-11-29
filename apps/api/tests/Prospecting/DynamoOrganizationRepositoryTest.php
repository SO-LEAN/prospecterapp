<?php

declare(strict_types=1);

namespace Tests\App\Prospecting;

use App\Prospecting\Persistence\DynamoOrganizationRepository;
use App\Prospecting\Persistence\OrganizationKeys;
use App\Shared\Persistence\ConditionFailed;
use App\Shared\Persistence\DynamoUnitOfWork;
use App\Shared\Typed;
use Prospecter\Core\Prospecting\Domain\Exception\ReferenceAlreadyUsed;
use Prospecter\Core\Prospecting\Domain\Exception\SiretAlreadyUsed;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\Organization;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Model\Prospector;
use Prospecter\Core\Prospecting\Domain\Model\ResemblanceKey;
use Prospecter\Core\Prospecting\Domain\Model\StartingPoint;
use Prospecter\Core\Prospecting\Domain\Model\WebPresence;
use Prospecter\Core\Prospecting\Domain\Model\Website;
use Prospecter\Core\Prospecting\Domain\Repository\OrganizationRepository;
use Prospecter\Core\Prospecting\Domain\Service\OrphanContacts;
use Prospecter\Core\SharedKernel\Domain\Company\LegalIdentity;
use Prospecter\Core\SharedKernel\Domain\Company\Siret;
use Prospecter\Core\SharedKernel\Domain\Contact\Address;
use Prospecter\Core\SharedKernel\Domain\Contact\ContactDetails;
use Prospecter\Core\SharedKernel\Domain\Contact\Email;
use Prospecter\Core\SharedKernel\Domain\Contact\EmailAlreadyUsed;
use Prospecter\Core\SharedKernel\Domain\Gesture\Gesture;
use Prospecter\Core\SharedKernel\Domain\Gesture\Origin;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Prospecter\Core\SharedKernel\Domain\Link\Designated;
use Prospecter\Core\SharedKernel\Domain\Link\ExternalReference;
use Prospecter\Core\SharedKernel\Domain\Link\ExternalReferences;
use Tests\App\Base\ApiTestCase;

/**
 * EmailUniqueness and SiretUniqueness check the email and the SIRET before saving; when two requests take one at
 * once, the conditional write of its reservation refuses the second one the same way (ADR 0039, 0048). The other questions are answered
 * by the items the repository keeps next to the organizations.
 */
class DynamoOrganizationRepositoryTest extends ApiTestCase
{
    private const string A_SIRET = '55210055400013';
    private const string ANOTHER_SIRET = '55210055400021';
    private const string A_PAGE = 'https://www.linkedin.com/company/acme-corp';
    private const string A_SITE = 'https://www.acme.fr';
    private const array STORED_UNDER_ITS_HOST = ['source' => 'linkedin.com', 'identifier' => 'linkedin.com/company/acme-corp', 'address' => self::A_PAGE];

    public function testTheReservationRefusesAnEmailTakenMeanwhile(): void
    {
        $organizations = self::service(OrganizationRepository::class);
        $prospector = new Prospector(new MemberId(self::newIdentity()), new AccountId(self::newIdentity()));
        $organizations->save($this->organizationWithTheEmail($prospector, 'contact@acme.test'));

        $this->expectException(EmailAlreadyUsed::class);

        $organizations->save($this->organizationWithTheEmail($prospector, 'contact@acme.test'));
    }

    public function testAnotherAccountMayProspectTheSameOrganization(): void
    {
        $organizations = self::service(OrganizationRepository::class);
        $organizations->save($this->organizationWithTheEmail(new Prospector(new MemberId(self::newIdentity()), new AccountId(self::newIdentity())), 'contact@acme.test'));

        $organizations->save($this->organizationWithTheEmail(new Prospector(new MemberId(self::newIdentity()), new AccountId(self::newIdentity())), 'contact@acme.test'));

        $this->addToAssertionCount(1);
    }

    public function testANewEmailFreesTheFormerOne(): void
    {
        $organizations = self::service(OrganizationRepository::class);
        $prospector = new Prospector(new MemberId(self::newIdentity()), new AccountId(self::newIdentity()));
        $acme = $this->organizationWithTheEmail($prospector, 'contact@acme.test');
        $organizations->save($acme);

        $acme->changeContactDetails(new ContactDetails(new Email('hello@acme.test')), new WebPresence(ExternalReferences::none()), $prospector->id, new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS));
        $organizations->save($acme);

        $this->assertFalse($organizations->isEmailUsed($prospector->accountId, new Email('contact@acme.test'), except: new OrganizationId(self::newIdentity())));
        $this->assertTrue($organizations->isEmailUsed($prospector->accountId, new Email('hello@acme.test'), except: new OrganizationId(self::newIdentity())));
    }

    public function testTheOrganizationsHavingEmailsAreFoundByTheirReservations(): void
    {
        $organizations = self::service(OrganizationRepository::class);
        $prospector = new Prospector(new MemberId(self::newIdentity()), new AccountId(self::newIdentity()));
        $acme = $this->organizationWithTheEmail($prospector, 'contact@acme.test');
        $organizations->save($acme);
        $organizations->save($this->organizationWithTheEmail(new Prospector(new MemberId(self::newIdentity()), new AccountId(self::newIdentity())), 'contact@globex.test'));

        $found = $organizations->havingEmails($prospector->accountId, [new Email('contact@acme.test'), new Email('contact@globex.test'), new Email('nobody@acme.test')]);

        $this->assertEquals(['contact@acme.test' => $acme->id()], $found);
    }

    public function testTheOrganizationsNamingAContactAreFoundInItsAccount(): void
    {
        $organizations = self::service(OrganizationRepository::class);
        $prospector = new Prospector(new MemberId(self::newIdentity()), new AccountId(self::newIdentity()), managesPersonalData: true);
        $ada = new ContactId(self::newIdentity());
        $acme = $this->organizationWithTheEmail($prospector, 'contact@acme.test');
        $acme->addContact($ada, by: $prospector->id, at: new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS));
        $organizations->save($acme);
        $organizations->save($this->organizationWithTheEmail($prospector, 'contact@globex.test'));

        $this->assertSame([(string) $acme->id()], array_map(static fn (Organization $organization): string => (string) $organization->id(), $organizations->withContacts([$ada], $prospector->accountId)));
        $this->assertSame([], $organizations->withContacts([$ada], new AccountId(self::newIdentity())));

        $acme->removeContact($ada, by: $prospector->id, at: new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS), orphans: new OrphanContacts($organizations));
        $organizations->save($acme);

        $this->assertSame([], $organizations->withContacts([$ada], $prospector->accountId));
    }

    public function testTheSubsidiariesOfAHoldingAreFound(): void
    {
        $organizations = self::service(OrganizationRepository::class);
        $prospector = new Prospector(new MemberId(self::newIdentity()), new AccountId(self::newIdentity()));
        $holding = $this->organizationWithTheEmail($prospector, 'contact@group.test');
        $subsidiary = $this->organizationWithTheEmail($prospector, 'contact@subsidiary.test');
        $subsidiary->attachToHolding($holding, by: $prospector->id, at: new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS));
        $organizations->save($holding);
        $organizations->save($subsidiary);

        $this->assertSame([(string) $subsidiary->id()], array_map(static fn (Organization $organization): string => (string) $organization->id(), $organizations->subsidiariesOf($holding->id())));
    }

    public function testTheOrganizationHoldingASiretIsFoundByIt(): void
    {
        $organizations = self::service(OrganizationRepository::class);
        $prospector = new Prospector(new MemberId(self::newIdentity()), new AccountId(self::newIdentity()));
        $acme = $this->organizationWithTheSiret($prospector, self::A_SIRET);
        $organizations->save($acme);

        $this->assertEquals($acme->id(), $organizations->withSiret($prospector->accountId, new Siret(self::A_SIRET), except: new OrganizationId(self::newIdentity()))?->id());
    }

    public function testAnOrganizationIsNotFoundByItsOwnSiret(): void
    {
        $organizations = self::service(OrganizationRepository::class);
        $acme = $this->organizationWithTheSiret(new Prospector(new MemberId(self::newIdentity()), new AccountId(self::newIdentity())), self::A_SIRET);
        $organizations->save($acme);

        $this->assertNull($organizations->withSiret($acme->accountId(), new Siret(self::A_SIRET), except: $acme->id()));
    }

    public function testTheReservationRefusesASiretTakenMeanwhile(): void
    {
        $organizations = self::service(OrganizationRepository::class);
        $prospector = new Prospector(new MemberId(self::newIdentity()), new AccountId(self::newIdentity()));
        $organizations->save($this->organizationWithTheSiret($prospector, self::A_SIRET));

        $this->expectException(SiretAlreadyUsed::class);

        $organizations->save($this->organizationWithTheSiret($prospector, self::A_SIRET));
    }

    public function testANewSiretFreesTheFormerOne(): void
    {
        $organizations = self::service(OrganizationRepository::class);
        $prospector = new Prospector(new MemberId(self::newIdentity()), new AccountId(self::newIdentity()));
        $acme = $this->organizationWithTheSiret($prospector, self::A_SIRET);
        $organizations->save($acme);

        $acme->reviseLegalIdentity(new LegalIdentity('ACME', siret: new Siret(self::ANOTHER_SIRET)), by: $prospector->id, at: new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS));
        $organizations->save($acme);

        $this->assertNull($organizations->withSiret($prospector->accountId, new Siret(self::A_SIRET), except: new OrganizationId(self::newIdentity())));
        $this->assertEquals($acme->id(), $organizations->withSiret($prospector->accountId, new Siret(self::ANOTHER_SIRET), except: new OrganizationId(self::newIdentity()))?->id());
    }

    public function testAnOrganizationNoLongerProspectedFreesItsSiret(): void
    {
        $organizations = self::service(OrganizationRepository::class);
        $acme = $this->organizationWithTheSiret(new Prospector(new MemberId(self::newIdentity()), new AccountId(self::newIdentity())), self::A_SIRET);
        $organizations->save($acme);

        $organizations->remove($acme);

        $this->assertNull($organizations->withSiret($acme->accountId(), new Siret(self::A_SIRET), except: new OrganizationId(self::newIdentity())));
    }

    public function testAnOrganizationIsReadBackAsItWasSaved(): void
    {
        $organizations = self::service(OrganizationRepository::class);
        $acme = $this->organizationWithTheEmail(new Prospector(new MemberId(self::newIdentity()), new AccountId(self::newIdentity())), 'contact@acme.test');
        $acme->releaseEvents();
        $organizations->save($acme);

        $this->assertEquals($acme, $organizations->get($acme->id()));
    }

    public function testAnOrganizationAnAiStartedIsReadBackCreatedByAnAi(): void
    {
        $organizations = self::service(OrganizationRepository::class);
        $acme = Organization::prospectedBy(new Gesture(new AccountId(self::newIdentity()), new MemberId(self::newIdentity()), new \DateTimeImmutable('2026-10-18 19:00 UTC'), Origin::Ai), new OrganizationId(self::newIdentity()), new StartingPoint(new LegalIdentity('ACME'), new ContactDetails()));
        $acme->releaseEvents();
        $organizations->save($acme);

        $this->assertEquals($acme, $organizations->get($acme->id()));
    }

    public function testAnOrganizationIsReadBackWithItsSiret(): void
    {
        $organizations = self::service(OrganizationRepository::class);
        $acme = $this->organizationWithTheSiret(new Prospector(new MemberId(self::newIdentity()), new AccountId(self::newIdentity())), self::A_SIRET);
        $acme->releaseEvents();
        $organizations->save($acme);

        $this->assertEquals($acme, $organizations->get($acme->id()));
    }

    public function testTheOrganizationHoldingALinkIsFoundByAnotherAddressOfItsReference(): void
    {
        $organizations = self::service(OrganizationRepository::class);
        $prospector = new Prospector(new MemberId(self::newIdentity()), new AccountId(self::newIdentity()));
        $acme = $this->organizationOnTheWeb($prospector, self::A_PAGE, null);
        $organizations->save($acme);

        $this->assertEquals($acme->id(), $organizations->withReference($prospector->accountId, self::reference('fr.linkedin.com/company/ACME-Corp/about'), except: new OrganizationId(self::newIdentity()))?->id());
    }

    public function testTheReservationRefusesALinkTakenMeanwhile(): void
    {
        $organizations = self::service(OrganizationRepository::class);
        $prospector = new Prospector(new MemberId(self::newIdentity()), new AccountId(self::newIdentity()));
        $organizations->save($this->organizationOnTheWeb($prospector, self::A_PAGE, null));

        $this->expectException(ReferenceAlreadyUsed::class);

        $organizations->save($this->organizationOnTheWeb($prospector, self::A_PAGE, null));
    }

    public function testALinkDroppedIsFreed(): void
    {
        $organizations = self::service(OrganizationRepository::class);
        $prospector = new Prospector(new MemberId(self::newIdentity()), new AccountId(self::newIdentity()));
        $acme = $this->organizationOnTheWeb($prospector, self::A_PAGE, null);
        $organizations->save($acme);

        $acme->changeContactDetails(new ContactDetails(), new WebPresence(ExternalReferences::none()), $prospector->id, new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS));
        $organizations->save($acme);

        $this->assertNull($organizations->withReference($prospector->accountId, self::reference(self::A_PAGE), except: new OrganizationId(self::newIdentity())));
    }

    public function testAnOrganizationNoLongerProspectedFreesItsLinks(): void
    {
        $organizations = self::service(OrganizationRepository::class);
        $acme = $this->organizationOnTheWeb(new Prospector(new MemberId(self::newIdentity()), new AccountId(self::newIdentity())), self::A_PAGE, null);
        $organizations->save($acme);

        $organizations->remove($acme);

        $this->assertNull($organizations->withReference($acme->accountId(), self::reference(self::A_PAGE), except: new OrganizationId(self::newIdentity())));
    }

    public function testTheOrganizationHoldingAWebsiteIsFoundByAnotherAddressOfItsDomain(): void
    {
        $organizations = self::service(OrganizationRepository::class);
        $prospector = new Prospector(new MemberId(self::newIdentity()), new AccountId(self::newIdentity()));
        $acme = $this->organizationOnTheWeb($prospector, null, self::A_SITE);
        $organizations->save($acme);

        $this->assertEquals($acme->id(), $organizations->withWebsiteOfDomain($prospector->accountId, new Website('https://acme.fr/blog'), except: new OrganizationId(self::newIdentity()))?->id());
    }

    public function testANewWebsiteFreesTheDomainOfTheFormerOne(): void
    {
        $organizations = self::service(OrganizationRepository::class);
        $prospector = new Prospector(new MemberId(self::newIdentity()), new AccountId(self::newIdentity()));
        $acme = $this->organizationOnTheWeb($prospector, null, self::A_SITE);
        $organizations->save($acme);

        $acme->changeContactDetails(new ContactDetails(), new WebPresence(ExternalReferences::none(), new Website('https://acme.com')), $prospector->id, new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS));
        $organizations->save($acme);

        $this->assertNull($organizations->withWebsiteOfDomain($prospector->accountId, new Website(self::A_SITE), except: new OrganizationId(self::newIdentity())));
    }

    public function testAnOrganizationNoLongerProspectedFreesTheDomainOfItsWebsite(): void
    {
        $organizations = self::service(OrganizationRepository::class);
        $acme = $this->organizationOnTheWeb(new Prospector(new MemberId(self::newIdentity()), new AccountId(self::newIdentity())), null, self::A_SITE);
        $organizations->save($acme);

        $organizations->remove($acme);

        $this->assertNull($organizations->withWebsiteOfDomain($acme->accountId(), new Website(self::A_SITE), except: new OrganizationId(self::newIdentity())));
    }

    public function testTheKeysWrittenAgainReserveTheLinksOfAnOrganization(): void
    {
        $prospector = new Prospector(new MemberId(self::newIdentity()), new AccountId(self::newIdentity()));
        $acme = $this->organizationOnTheWeb($prospector, self::A_PAGE, null);
        self::service(OrganizationRepository::class)->save($acme);
        self::tableOf('prospecting')->batch([], [[sprintf('REFERENCE#%s#linkedInCompany#acme-corp', $prospector->accountId->value), 'REFERENCE']]);

        self::service(DynamoOrganizationRepository::class)->writeTheKeysAgain();

        $this->assertEquals($acme->id(), self::service(OrganizationRepository::class)->withReference($prospector->accountId, self::reference(self::A_PAGE), except: new OrganizationId(self::newIdentity()))?->id());
    }

    public function testTheKeysWrittenAgainTakeTheLinkedInPageOfAnOrganizationWrittenBeforeTheLinksAsOneOfThem(): void
    {
        $prospector = new Prospector(new MemberId(self::newIdentity()), new AccountId(self::newIdentity()));
        $acme = $this->organizationOnTheWeb($prospector, self::A_PAGE, null);
        self::service(OrganizationRepository::class)->save($acme);
        $this->writtenBeforeTheLinks($acme);

        self::service(DynamoOrganizationRepository::class)->writeTheKeysAgain();

        $this->assertEquals($acme->id(), self::service(OrganizationRepository::class)->withReference($prospector->accountId, self::reference(self::A_PAGE), except: new OrganizationId(self::newIdentity()))?->id());
        $this->assertNull(self::tableOf('prospecting')->item(sprintf('LINKEDIN_PAGE#%s#%s', $prospector->accountId->value, self::A_PAGE), 'LINKEDIN_PAGE'));
    }

    public function testAnOrganizationWrittenBeforeTheLinksIsReadWithItsLinkedInPageAsOneOfThem(): void
    {
        $organizations = self::service(OrganizationRepository::class);
        $acme = $this->organizationOnTheWeb(new Prospector(new MemberId(self::newIdentity()), new AccountId(self::newIdentity())), self::A_PAGE, null);
        $acme->releaseEvents();
        $organizations->save($acme);
        $this->writtenBeforeTheLinks($acme);

        $this->assertEquals($acme, $organizations->get($acme->id()));
    }

    public function testALinkIsReadAsItWasStoredThoughItsAddressIsRecognizedOtherwiseToday(): void
    {
        $prospector = new Prospector(new MemberId(self::newIdentity()), new AccountId(self::newIdentity()));
        $acme = $this->organizationOnTheWeb($prospector, self::A_PAGE, null);
        self::service(OrganizationRepository::class)->save($acme);
        $this->storedWithTheLink($acme, self::STORED_UNDER_ITS_HOST);

        $this->assertSame([['linkedin.com', 'linkedin.com/company/acme-corp']], self::sourcesAndIdentifiersOf(self::service(OrganizationRepository::class)->get($acme->id())));
    }

    public function testTheKeysWrittenAgainRecognizeAgainALinkStoredUnderTheHostOfASourceKnownSince(): void
    {
        $prospector = new Prospector(new MemberId(self::newIdentity()), new AccountId(self::newIdentity()));
        $acme = $this->organizationOnTheWeb($prospector, self::A_PAGE, null);
        self::service(OrganizationRepository::class)->save($acme);
        $this->storedWithTheLink($acme, self::STORED_UNDER_ITS_HOST);

        self::service(DynamoOrganizationRepository::class)->writeTheKeysAgain();

        $this->assertSame([['linkedInCompany', 'acme-corp']], self::sourcesAndIdentifiersOf(self::service(OrganizationRepository::class)->get($acme->id())));
        $this->assertEquals($acme->id(), self::service(OrganizationRepository::class)->withReference($prospector->accountId, self::reference(self::A_PAGE), except: new OrganizationId(self::newIdentity()))?->id());
        $this->assertNull(self::tableOf('prospecting')->item(sprintf('REFERENCE#%s#linkedin.com#linkedin.com/company/acme-corp', $prospector->accountId->value), 'REFERENCE'));
    }

    public function testTheKeysWrittenAgainKeepAsItWasStoredALinkRefusedToday(): void
    {
        $prospector = new Prospector(new MemberId(self::newIdentity()), new AccountId(self::newIdentity()));
        $acme = $this->organizationOnTheWeb($prospector, self::A_PAGE, null);
        self::service(OrganizationRepository::class)->save($acme);
        $this->storedWithTheLink($acme, ['source' => 'linkedin.com', 'identifier' => 'linkedin.com/in/ada', 'address' => 'https://www.linkedin.com/in/ada']);

        self::service(DynamoOrganizationRepository::class)->writeTheKeysAgain();

        $this->assertSame([['linkedin.com', 'linkedin.com/in/ada']], self::sourcesAndIdentifiersOf(self::service(OrganizationRepository::class)->get($acme->id())));
    }

    public function testTheKeysWrittenAgainReserveTheDomainOfTheWebsiteOfAnOrganization(): void
    {
        $prospector = new Prospector(new MemberId(self::newIdentity()), new AccountId(self::newIdentity()));
        $acme = $this->organizationOnTheWeb($prospector, null, self::A_SITE);
        self::service(OrganizationRepository::class)->save($acme);
        self::tableOf('prospecting')->batch([], [[sprintf('WEBSITE#%s#acme.fr', $prospector->accountId->value), 'WEBSITE']]);

        self::service(DynamoOrganizationRepository::class)->writeTheKeysAgain();

        $this->assertEquals($acme->id(), self::service(OrganizationRepository::class)->withWebsiteOfDomain($prospector->accountId, new Website(self::A_SITE), except: new OrganizationId(self::newIdentity()))?->id());
    }

    public function testAnOrganizationIsReadBackWithItsLinksAndItsWebsite(): void
    {
        $organizations = self::service(OrganizationRepository::class);
        $acme = $this->organizationOnTheWeb(new Prospector(new MemberId(self::newIdentity()), new AccountId(self::newIdentity())), self::A_PAGE, self::A_SITE);
        $acme->releaseEvents();
        $organizations->save($acme);

        $this->assertEquals($acme, $organizations->get($acme->id()));
    }

    public function testTheOrganizationsThatExistAmongIdsAreReadInOneBatch(): void
    {
        $organizations = self::service(OrganizationRepository::class);
        $acme = $this->organizationWithTheEmail(new Prospector(new MemberId(self::newIdentity()), new AccountId(self::newIdentity())), 'contact@acme.test');
        $organizations->save($acme);

        $found = $organizations->ofIds([$acme->id(), new OrganizationId(self::newIdentity())]);

        $this->assertEquals([$acme->id()], array_map(static fn (Organization $organization): OrganizationId => $organization->id(), $found));
    }

    public function testTheOrganizationsResemblingAnotherAreFoundByTheirKey(): void
    {
        $organizations = self::service(OrganizationRepository::class);
        $prospector = new Prospector(new MemberId(self::newIdentity()), new AccountId(self::newIdentity()));
        $acme = $this->organizationIn($prospector, 'Acme SAS', 'Lyon');
        $organizations->save($acme);

        $this->assertEquals([$acme->id()], $organizations->resembling($prospector->accountId, self::resemblanceKeyOf($this->organizationIn($prospector, 'ACME', 'Lyon')), except: new OrganizationId(self::newIdentity())));
    }

    public function testAnOrganizationNoLongerProspectedResemblesNoOtherOne(): void
    {
        $organizations = self::service(OrganizationRepository::class);
        $prospector = new Prospector(new MemberId(self::newIdentity()), new AccountId(self::newIdentity()));
        $acme = $this->organizationIn($prospector, 'Acme SAS', 'Lyon');
        $organizations->save($acme);

        $organizations->remove($acme);

        $this->assertSame([], $organizations->resembling($prospector->accountId, self::resemblanceKeyOf($acme), except: new OrganizationId(self::newIdentity())));
    }

    public function testAnOrganizationMovedNoLongerResemblesThoseOfItsFormerCity(): void
    {
        $organizations = self::service(OrganizationRepository::class);
        $prospector = new Prospector(new MemberId(self::newIdentity()), new AccountId(self::newIdentity()));
        $acme = $this->organizationIn($prospector, 'Acme SAS', 'Lyon');
        $organizations->save($acme);
        $formerKey = self::resemblanceKeyOf($acme);

        $acme->relocateTo(new Address(city: 'Marseille'), null, by: $prospector->id, at: new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS));
        $organizations->save($acme);

        $this->assertSame([], $organizations->resembling($prospector->accountId, $formerKey, except: new OrganizationId(self::newIdentity())));
    }

    public function testAnOrganizationResemblingAnotherIsReadBackWithItsPossibleDuplicates(): void
    {
        $organizations = self::service(OrganizationRepository::class);
        $prospector = new Prospector(new MemberId(self::newIdentity()), new AccountId(self::newIdentity()));
        $acme = $this->organizationIn($prospector, 'Acme SAS', 'Lyon');
        $acme->suspectDuplicateOf(new OrganizationId(self::newIdentity()), by: $prospector->id, at: new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS));
        $acme->releaseEvents();
        $organizations->save($acme);

        $this->assertEquals($acme, $organizations->get($acme->id()));
    }

    public function testTheKeysWrittenAgainLinkAnOrganizationToThoseResemblingIt(): void
    {
        $prospector = new Prospector(new MemberId(self::newIdentity()), new AccountId(self::newIdentity()));
        $acme = $this->organizationIn($prospector, 'Acme SAS', 'Lyon');
        self::service(OrganizationRepository::class)->save($acme);
        self::tableOf('prospecting')->batch([], [[sprintf('RESEMBLANCE#%s#%s', $prospector->accountId->value, $acme->resemblanceKey()), 'ORGANIZATION#'.$acme->id()]]);

        self::service(DynamoOrganizationRepository::class)->writeTheKeysAgain();

        $this->assertEquals([$acme->id()], self::service(OrganizationRepository::class)->resembling($prospector->accountId, self::resemblanceKeyOf($acme), except: new OrganizationId(self::newIdentity())));
    }

    public function testAnOrganizationIsReadBackWithTheOrganizationsItIsNotADuplicateOf(): void
    {
        $organizations = self::service(OrganizationRepository::class);
        $prospector = new Prospector(new MemberId(self::newIdentity()), new AccountId(self::newIdentity()));
        $acme = $this->organizationIn($prospector, 'Acme SAS', 'Lyon');
        $acme->knowItIsNoDuplicateOf(new OrganizationId(self::newIdentity()), by: $prospector->id, at: new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS));
        $acme->releaseEvents();
        $organizations->save($acme);

        $this->assertEquals($acme, $organizations->get($acme->id()));
    }

    public function testAnOrganizationChangedSinceItWasReadIsNotSavedOverTheChange(): void
    {
        $organizations = self::service(OrganizationRepository::class);
        $prospector = new Prospector(new MemberId(self::newIdentity()), new AccountId(self::newIdentity()), managesPersonalData: true);
        $acme = $this->organizationWithTheEmail($prospector, 'contact@acme.test');
        $organizations->save($acme);
        $grace = new ContactId(self::newIdentity());
        $unitOfWork = self::service(DynamoUnitOfWork::class);
        $unitOfWork->begin();
        $read = $organizations->get($acme->id());
        $this->anotherRequestAttaches($grace, $acme->id(), $prospector);
        $read->addContact(new ContactId(self::newIdentity()), by: $prospector->id, at: new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS));
        $organizations->save($read);

        try {
            $unitOfWork->commit();
            $this->fail('The save was expected to be cancelled');
        } catch (ConditionFailed) {
            $unitOfWork->discard();
        }

        $this->assertTrue($organizations->get($acme->id())->hasContact($grace), 'the contact attached meanwhile stays');
    }

    public function testAnOrganizationChangedSinceItWasReadIsNotRemovedOverTheChange(): void
    {
        $organizations = self::service(OrganizationRepository::class);
        $prospector = new Prospector(new MemberId(self::newIdentity()), new AccountId(self::newIdentity()), managesPersonalData: true);
        $acme = $this->organizationWithTheEmail($prospector, 'contact@acme.test');
        $organizations->save($acme);
        $grace = new ContactId(self::newIdentity());
        $unitOfWork = self::service(DynamoUnitOfWork::class);
        $unitOfWork->begin();
        $read = $organizations->get($acme->id());
        $this->anotherRequestAttaches($grace, $acme->id(), $prospector);
        $organizations->remove($read);

        try {
            $unitOfWork->commit();
            $this->fail('The removal was expected to be cancelled');
        } catch (ConditionFailed) {
            $unitOfWork->discard();
        }

        $this->assertTrue($organizations->get($acme->id())->hasContact($grace), 'the organization stays, with the contact attached meanwhile');
    }

    private function anotherRequestAttaches(ContactId $contact, OrganizationId $organization, Prospector $prospector): void
    {
        $organizations = new DynamoOrganizationRepository($this->asAnotherRequest(self::tableOf('prospecting')));
        $attaching = $organizations->get($organization);
        $attaching->addContact($contact, by: $prospector->id, at: new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS));
        $organizations->save($attaching);
    }

    private function organizationOnTheWeb(Prospector $prospector, ?string $page, ?string $site): Organization
    {
        $organization = Organization::prospectedBy(new Gesture($prospector->accountId, $prospector->id, new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS)), new OrganizationId(self::newIdentity()), new StartingPoint(new LegalIdentity('ACME'), new ContactDetails()));
        $organization->changeContactDetails(new ContactDetails(), new WebPresence(ExternalReferences::designating(array_filter([$page]), Designated::Organization), Website::orNone($site)), $prospector->id, new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS));

        return $organization;
    }

    /**
     * Its document and its reservation as if its link had been noted before its source was known, or under another
     * rule than today's.
     *
     * @param array{source: string, identifier: string, address: string} $link
     */
    private function storedWithTheLink(Organization $organization, array $link): void
    {
        $item = self::storedItem(self::tableOf('prospecting'), OrganizationKeys::organization($organization->id()->value), OrganizationKeys::ORGANIZATION);
        $item['organization'] = ['references' => [$link]] + Typed::document($item['organization']);
        $reservation = sprintf('REFERENCE#%s#%s#%s', $organization->accountId()->value, $link['source'], $link['identifier']);
        self::tableOf('prospecting')->batch([$item, ['PK' => $reservation, 'SK' => 'REFERENCE', 'ownerId' => $organization->id()->value]], [[sprintf('REFERENCE#%s#linkedInCompany#acme-corp', $organization->accountId()->value), 'REFERENCE']]);
    }

    /**
     * @return list<array{string, string}>
     */
    private static function sourcesAndIdentifiersOf(Organization $organization): array
    {
        return array_map(static fn (ExternalReference $reference): array => [$reference->source, $reference->identifier], $organization->references()->all());
    }

    private static function resemblanceKeyOf(Organization $organization): ResemblanceKey
    {
        $key = $organization->resemblanceKey();
        self::assertNotNull($key);

        return $key;
    }

    private static function reference(string $address): ExternalReference
    {
        return ExternalReference::designating($address, Designated::Organization);
    }

    /**
     * Its document and its reservation as they were written before the links: its LinkedIn page alone.
     */
    private function writtenBeforeTheLinks(Organization $organization): void
    {
        $key = OrganizationKeys::organization($organization->id()->value);
        $item = self::storedItem(self::tableOf('prospecting'), $key, OrganizationKeys::ORGANIZATION);
        $document = Typed::document($item['organization']);
        $page = Typed::string(Typed::documents($document['references'])[0]['address']);
        unset($document['references']);
        $item['organization'] = ['linkedInPage' => $page] + $document;
        $reservation = sprintf('LINKEDIN_PAGE#%s#%s', $organization->accountId()->value, $page);
        self::tableOf('prospecting')->batch([$item, ['PK' => $reservation, 'SK' => 'LINKEDIN_PAGE', 'ownerId' => $organization->id()->value]], [[sprintf('REFERENCE#%s#linkedInCompany#acme-corp', $organization->accountId()->value), 'REFERENCE']]);
    }

    private function organizationIn(Prospector $prospector, string $corporateName, string $city): Organization
    {
        $organization = Organization::prospectedBy(new Gesture($prospector->accountId, $prospector->id, new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS)), new OrganizationId(self::newIdentity()), new StartingPoint(new LegalIdentity($corporateName), new ContactDetails()));
        $organization->relocateTo(new Address(city: $city), null, by: $prospector->id, at: new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS));

        return $organization;
    }

    private function organizationWithTheSiret(Prospector $prospector, string $siret): Organization
    {
        return Organization::prospectedBy(new Gesture($prospector->accountId, $prospector->id, new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS)), new OrganizationId(self::newIdentity()), new StartingPoint(new LegalIdentity('ACME', siret: new Siret($siret)), new ContactDetails()));
    }

    private function organizationWithTheEmail(Prospector $prospector, string $email): Organization
    {
        return Organization::prospectedBy(new Gesture($prospector->accountId, $prospector->id, new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS)), new OrganizationId(self::newIdentity()), new StartingPoint(new LegalIdentity(), new ContactDetails(new Email($email))));
    }
}
