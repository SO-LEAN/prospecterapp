<?php

declare(strict_types=1);

namespace Tests\App\Prospecting;

use App\Prospecting\Persistence\DynamoOrganizationRepository;
use Prospecter\Core\Prospecting\Application\Organization\SearchProspectedOrganizations\FoundOrganization;
use Prospecter\Core\Prospecting\Application\Port\FoundOrganizationRetriever;
use Prospecter\Core\Prospecting\Application\Port\OrganizationsToLocateRetriever;
use Prospecter\Core\Prospecting\Application\Port\OrganizationSummaryRetriever;
use Prospecter\Core\Prospecting\Application\PossibleDuplicate;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\Organization;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Model\Prospector;
use Prospecter\Core\Prospecting\Domain\Model\StartingPoint;
use Prospecter\Core\Prospecting\Domain\Repository\OrganizationRepository;
use Prospecter\Core\SharedKernel\Domain\Company\LegalIdentity;
use Prospecter\Core\SharedKernel\Domain\Contact\Address;
use Prospecter\Core\SharedKernel\Domain\Contact\ContactDetails;
use Prospecter\Core\SharedKernel\Domain\Gesture\Gesture;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Prospecter\Core\SharedKernel\Domain\Location\GeoPoint;
use Prospecter\Core\SharedKernel\Domain\Location\Location;
use Prospecter\Core\SharedKernel\Domain\Search\SearchKey;
use Tests\App\Base\ApiTestCase;

/**
 * The retriever builds the organizations of a list from the items the repository wrote, without restoring them
 * (ADR 0088).
 */
class DynamoFoundOrganizationRetrieverTest extends ApiTestCase
{
    public function testTheOrganizationsOfAListResemblingOthersNameTheirPossibleDuplicates(): void
    {
        $prospector = new Prospector(new MemberId(self::newIdentity()), new AccountId(self::newIdentity()));
        $acme = $this->prospect($prospector, 'Acme SAS');
        $duplicate = $this->prospect($prospector, 'ACME s.a.s');
        $acme->suspectDuplicateOf($duplicate->id(), $prospector->id, new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS));
        $duplicate->suspectDuplicateOf($acme->id(), $prospector->id, new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS));
        self::service(OrganizationRepository::class)->save($acme);
        self::service(OrganizationRepository::class)->save($duplicate);

        $found = self::service(FoundOrganizationRetriever::class)->sliceProspectedBy($prospector->accountId, null, null, 10)->organizations;

        $this->assertEquals([[new PossibleDuplicate($acme->id()->value, 'Acme SAS')], [new PossibleDuplicate($duplicate->id()->value, 'ACME s.a.s')]], array_column($found, 'possibleDuplicates'));
    }

    public function testAnOrganizationOfAListCountsItsContacts(): void
    {
        $prospector = $this->aProspector();
        $acme = $this->prospect($prospector, 'Acme SAS');
        $acme->addContact(new ContactId(self::newIdentity()), $prospector->id, new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS));
        $acme->addContact(new ContactId(self::newIdentity()), $prospector->id, new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS));
        self::service(OrganizationRepository::class)->save($acme);

        $found = self::service(FoundOrganizationRetriever::class)->sliceProspectedBy($prospector->accountId, null, null, 10)->organizations;

        $this->assertSame([2], array_column($found, 'contacts'));
    }

    public function testTheIdsFoundAreThoseOfAllTheAccountsOrganizationsTheSearchFinds(): void
    {
        $prospector = $this->aProspector();
        $aircraft = $this->prospect($prospector, 'Safran Aircraft');
        $nacelles = $this->prospect($prospector, 'Safran Nacelles');
        $this->prospect($prospector, 'Globex');
        $this->prospect($this->aProspector(), 'Safran Landing');

        $search = SearchKey::of('safran');
        $this->assertNotNull($search);

        $found = self::service(FoundOrganizationRetriever::class)->idsFoundBy($prospector->accountId, $search);

        $this->assertEqualsCanonicalizing([$aircraft->id(), $nacelles->id()], $found);
    }

    public function testTheOrganizationsToLocateAreTheAccountsOrganizationsWithoutAGeoPointNewestFirst(): void
    {
        $prospector = $this->aProspector();
        $acme = $this->prospect($prospector, 'Acme SAS');
        $this->locate($this->prospect($prospector, 'Globex'), $prospector);
        $initech = $this->prospect($prospector, 'Initech');
        $this->prospect($this->aProspector(), 'Umbrella');

        $page = self::service(OrganizationsToLocateRetriever::class)->sliceOf($prospector->accountId, null, 10);

        $this->assertSame([[$initech->id()->value, 'Initech'], [$acme->id()->value, 'Acme SAS']], array_map(static fn (FoundOrganization $organization): array => [$organization->id, $organization->fullName], $page->organizations));
        $this->assertNull($page->next);
    }

    public function testAnOrganizationThatLosesItsGeoPointIsToLocateAgain(): void
    {
        $prospector = $this->aProspector();
        $acme = $this->prospect($prospector, 'Acme SAS');
        $this->locate($acme, $prospector);

        $acme->relocateTo(new Address(city: 'Nulle-part'), null, by: $prospector->id, at: new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS));
        self::service(OrganizationRepository::class)->save($acme);

        $this->assertSame([$acme->id()->value], array_column(self::service(OrganizationsToLocateRetriever::class)->sliceOf($prospector->accountId, null, 10)->organizations, 'id'));
    }

    public function testTheOrganizationsToLocateComeBySlicesAfterTheirCursor(): void
    {
        $prospector = $this->aProspector();
        $acme = $this->prospect($prospector, 'Acme SAS');
        $globex = $this->prospect($prospector, 'Globex');
        $initech = $this->prospect($prospector, 'Initech');
        $organizationsToLocate = self::service(OrganizationsToLocateRetriever::class);

        $first = $organizationsToLocate->sliceOf($prospector->accountId, null, 2);
        $next = $organizationsToLocate->sliceOf($prospector->accountId, $first->next, 2);

        $this->assertSame([$initech->id()->value, $globex->id()->value], array_column($first->organizations, 'id'));
        $this->assertSame($globex->id()->value, $first->next);
        $this->assertSame([$acme->id()->value], array_column($next->organizations, 'id'));
        $this->assertNull($next->next);
    }

    public function testAnOrganizationNoLongerProspectedTakesNoPlaceInASliceToLocate(): void
    {
        $prospector = $this->aProspector();
        $this->prospect($prospector, 'Acme SAS');
        $globex = $this->prospect($prospector, 'Globex');
        self::service(OrganizationRepository::class)->remove($this->prospect($prospector, 'Initech'));

        $page = self::service(OrganizationsToLocateRetriever::class)->sliceOf($prospector->accountId, null, 1);

        $this->assertSame([$globex->id()->value], array_column($page->organizations, 'id'));
        $this->assertSame($globex->id()->value, $page->next);
    }

    public function testTheKeysWrittenAgainListAnOrganizationStoredBeforeItsLinkAmongThoseToLocate(): void
    {
        $prospector = $this->aProspector();
        $acme = $this->prospect($prospector, 'Acme SAS');
        $this->locate($this->prospect($prospector, 'Globex'), $prospector);
        self::tableOf('prospecting')->batch([], [['TO_LOCATE#'.$prospector->accountId->value, 'ORGANIZATION#'.$acme->id()->value]]);

        self::service(DynamoOrganizationRepository::class)->writeTheKeysAgain();

        $this->assertSame([$acme->id()->value], array_column(self::service(OrganizationsToLocateRetriever::class)->sliceOf($prospector->accountId, null, 10)->organizations, 'id'));
    }

    public function testTheSummariesAskedForComeInTheirOrderWithoutThoseOfAnotherAccountOrNoLongerProspected(): void
    {
        $prospector = $this->aProspector();
        $acme = $this->prospect($prospector, 'Acme SAS');
        $globex = $this->prospect($prospector, 'Globex');
        $this->locate($globex, $prospector);
        $initech = $this->prospect($prospector, 'Initech');
        self::service(OrganizationRepository::class)->remove($initech);
        $umbrella = $this->prospect($this->aProspector(), 'Umbrella');

        $summaries = self::service(OrganizationSummaryRetriever::class)->summariesOf($prospector->accountId, [$globex->id(), $umbrella->id(), $initech->id(), $acme->id()]);

        $this->assertSame([[$globex->id()->value, 'Globex', 'Strasbourg', 48.58], [$acme->id()->value, 'Acme SAS', null, null]], array_map(static fn (FoundOrganization $organization): array => [$organization->id, $organization->fullName, $organization->city, $organization->latitude], $summaries));
    }

    public function testTheOrganizationsNamedAreTheSummariesAskedFor(): void
    {
        $prospector = $this->aProspector();
        $acme = $this->prospect($prospector, 'Acme SAS');
        $umbrella = $this->prospect($this->aProspector(), 'Umbrella');

        $named = self::service(OrganizationSummaryRetriever::class)->named($prospector->accountId, [$umbrella->id(), $acme->id()]);

        $this->assertSame([[$acme->id()->value, 'Acme SAS']], array_map(static fn (FoundOrganization $organization): array => [$organization->id, $organization->fullName], $named->organizations));
    }

    private function aProspector(): Prospector
    {
        return new Prospector(new MemberId(self::newIdentity()), new AccountId(self::newIdentity()));
    }

    private function locate(Organization $organization, Prospector $prospector): void
    {
        $organization->relocateTo(new Address(city: 'Strasbourg'), new Location(new GeoPoint(7.75, 48.58), '67482'), by: $prospector->id, at: new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS));
        self::service(OrganizationRepository::class)->save($organization);
    }

    private function prospect(Prospector $prospector, string $corporateName): Organization
    {
        $organization = Organization::prospectedBy(new Gesture($prospector->accountId, $prospector->id, new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS)), new OrganizationId(self::newIdentity()), new StartingPoint(new LegalIdentity($corporateName), new ContactDetails()));
        self::service(OrganizationRepository::class)->save($organization);

        return $organization;
    }
}
