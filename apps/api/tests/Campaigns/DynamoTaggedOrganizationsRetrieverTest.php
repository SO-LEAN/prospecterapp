<?php

declare(strict_types=1);

namespace Tests\App\Campaigns;

use Prospecter\Core\Campaigns\Application\Port\OrganizationTagSources;
use Prospecter\Core\Campaigns\Application\Port\TaggedOrganizationsRetriever;
use Prospecter\Core\Campaigns\Application\Tagging\FactRecorder;
use Prospecter\Core\Campaigns\Domain\Model\ContactId;
use Prospecter\Core\Campaigns\Domain\Model\Holder;
use Prospecter\Core\Campaigns\Domain\Model\Locality;
use Prospecter\Core\Campaigns\Domain\Model\OrganizationFact;
use Prospecter\Core\Campaigns\Domain\Model\OrganizationId;
use Prospecter\Core\Campaigns\Domain\Model\ProspectingStatus;
use Prospecter\Core\Campaigns\Domain\Model\Tag;
use Prospecter\Core\Campaigns\Domain\Model\Tagging;
use Prospecter\Core\Campaigns\Domain\Repository\ProspectingStatusRepository;
use Prospecter\Core\Campaigns\Domain\Repository\TaggingRepository;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Tests\App\Base\ApiTestCase;

/**
 * What each of an account's organizations derives its tags from, read in its partition at once to search them by
 * their tags: each organization its fact says is prospected, its tagging and where it is (ADR 0142).
 */
class DynamoTaggedOrganizationsRetrieverTest extends ApiTestCase
{
    private const string ILLKIRCH = '67218';

    private AccountId $account;

    protected function setUp(): void
    {
        parent::setUp();
        $this->account = new AccountId(self::newIdentity());
    }

    public function testEveryOrganizationProspectedComesWithWhatItsTagsDeriveFrom(): void
    {
        $acme = new OrganizationId(self::newIdentity());
        $globex = new OrganizationId(self::newIdentity());
        $this->recorder()->record(new OrganizationFact($this->account, $acme, 1, true, [new ContactId(self::newIdentity())], new Locality(self::ILLKIRCH, 'FR')));
        $this->recorder()->record(new OrganizationFact($this->account, $globex, 1, true, [], Locality::unknown()));
        $this->tag(Holder::organization($acme), '#IT_SERVICES_FIRM');
        $this->tag(Holder::contact(new ContactId(self::newIdentity())), '#DECISION_MAKER');

        $this->assertEquals([
            new OrganizationTagSources($acme->value, ['#IT_SERVICES_FIRM'], ['municipalityCode' => self::ILLKIRCH, 'country' => 'FR']),
            new OrganizationTagSources($globex->value, [], ['municipalityCode' => null, 'country' => null]),
        ], $this->sorted($this->retriever()->sourcesOfEveryOrganization($this->account), [$acme->value, $globex->value]));
    }

    public function testAnOrganizationComesWithTheStatusKeptForIt(): void
    {
        $acme = new OrganizationId(self::newIdentity());
        $this->recorder()->record(new OrganizationFact($this->account, $acme, 1, true, [], Locality::unknown()));

        self::service(ProspectingStatusRepository::class)->keep($this->account, Holder::organization($acme), ProspectingStatus::Client);

        $this->assertSame([ProspectingStatus::Client->value], array_column($this->retriever()->sourcesOfEveryOrganization($this->account), 'status'));
    }

    public function testAnOrganizationNoLongerProspectedIsLeftOut(): void
    {
        $acme = new OrganizationId(self::newIdentity());
        $this->recorder()->record(new OrganizationFact($this->account, $acme, 1, true, [], Locality::unknown()));

        $this->recorder()->record(new OrganizationFact($this->account, $acme, 0, false, [], Locality::unknown()));

        $this->assertSame([], $this->retriever()->sourcesOfEveryOrganization($this->account));
    }

    public function testTheOrganizationsOfAnotherAccountAreLeftOut(): void
    {
        $other = new AccountId(self::newIdentity());
        $this->recorder()->record(new OrganizationFact($other, new OrganizationId(self::newIdentity()), 1, true, [], Locality::unknown()));

        $this->assertSame([], $this->retriever()->sourcesOfEveryOrganization($this->account));
    }

    private function tag(Holder $holder, string $tag): void
    {
        $tagging = Tagging::of($this->account, $holder, new MemberId(self::newIdentity()), new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS));
        $tagging->tagWith([Tag::written($tag)], by: new MemberId(self::newIdentity()), at: new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS));
        $this->taggings()->save($tagging);
    }

    /**
     * @param list<OrganizationTagSources> $sources
     * @param list<string>                 $order   the organizations' ids, in the order expected
     *
     * @return list<OrganizationTagSources>
     */
    private function sorted(array $sources, array $order): array
    {
        usort($sources, static fn (OrganizationTagSources $one, OrganizationTagSources $other): int => array_search($one->organizationId, $order, true) <=> array_search($other->organizationId, $order, true));

        return $sources;
    }

    private function recorder(): FactRecorder
    {
        return self::service(FactRecorder::class);
    }

    private function taggings(): TaggingRepository
    {
        return self::service(TaggingRepository::class);
    }

    private function retriever(): TaggedOrganizationsRetriever
    {
        return self::service(TaggedOrganizationsRetriever::class);
    }
}
