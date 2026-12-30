<?php

declare(strict_types=1);

namespace Tests\App\Campaigns;

use Prospecter\Core\Campaigns\Application\Port\OrganizationTagSources;
use Prospecter\Core\Campaigns\Application\Port\TagsRetriever;
use Prospecter\Core\Campaigns\Application\Tagging\FactRecorder;
use Prospecter\Core\Campaigns\Domain\Model\Holder;
use Prospecter\Core\Campaigns\Domain\Model\Locality;
use Prospecter\Core\Campaigns\Domain\Model\OrganizationFact;
use Prospecter\Core\Campaigns\Domain\Model\OrganizationId;
use Prospecter\Core\Campaigns\Domain\Model\Tag;
use Prospecter\Core\Campaigns\Domain\Model\Tagging;
use Prospecter\Core\Campaigns\Domain\Repository\TaggingRepository;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Tests\App\Base\ApiTestCase;

/**
 * What organizations' tags derive from, read by their keys in one batch: each one's tagging, and where its fact says it
 * is (ADR 0088, 0142).
 */
class DynamoTagsRetrieverTest extends ApiTestCase
{
    private const string ILLKIRCH = '67218';

    private AccountId $account;

    protected function setUp(): void
    {
        parent::setUp();
        $this->account = new AccountId(self::newIdentity());
    }

    public function testEachOrganizationComesWithItsTagsAndWhereItIs(): void
    {
        $acme = new OrganizationId(self::newIdentity());
        $globex = new OrganizationId(self::newIdentity());
        self::service(FactRecorder::class)->record(new OrganizationFact($this->account, $acme, 1, true, [], new Locality(self::ILLKIRCH, 'FR')));
        $this->tag(Holder::organization($acme), '#IT_SERVICES_FIRM', '#PHP');

        $sources = self::service(TagsRetriever::class)->sourcesOfOrganizations($this->account, [$globex, $acme]);

        $this->assertEquals([
            new OrganizationTagSources($globex->value, [], null),
            new OrganizationTagSources($acme->value, ['#IT_SERVICES_FIRM', '#PHP'], ['municipalityCode' => self::ILLKIRCH, 'country' => 'FR']),
        ], $sources);
    }

    private function tag(Holder $holder, string ...$tags): void
    {
        $at = new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS);
        $tagging = Tagging::of($this->account, $holder, new MemberId(self::newIdentity()), $at);
        $tagging->tagWith(array_values(array_map(Tag::written(...), $tags)), by: new MemberId(self::newIdentity()), at: $at);
        self::service(TaggingRepository::class)->save($tagging);
    }
}
