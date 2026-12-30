<?php

declare(strict_types=1);

namespace Tests\App\Campaigns\Migration;

use App\Campaigns\Migration\Migration20261230100000;
use App\Campaigns\Persistence\StoredTagNames;
use App\Shared\Migration\Migrations;
use App\Shared\Typed;
use Tests\App\Base\ApiTestCase;
use Tests\App\Base\ReadsResources;

/**
 * The migration writes in English the predefined tags that the Campaigns table holds in French, on the holders and on
 * the campaigns. The demonstration: SOLEAN IT prospects Babbage & Co, whose contact is Ada.
 */
class Migration20261230100000Test extends ApiTestCase
{
    use ReadsResources;

    protected function setUp(): void
    {
        parent::setUp();
        $this->login();
    }

    public function testAnOrganizationCarriesTheEnglishNamesAndKeepsItsOwnTags(): void
    {
        [$babbage] = $this->babbageAndAda();
        $this->requestJson('POST', '/api/organizations/'.$babbage.'/tags', ['tags' => ['#ESN', '#SALON_2026', '#APPORTEUR']]);

        self::service(Migration20261230100000::class)->migrate();

        $this->assertSame(['#IT_SERVICES_FIRM', '#REFERRAL_PARTNER', '#SALON_2026'], $this->tagsOf('organizations', $babbage));
    }

    public function testAContactCarriesTheEnglishNames(): void
    {
        [, $ada] = $this->babbageAndAda();
        $this->requestJson('POST', '/api/contacts/'.$ada.'/tags', ['tags' => ['#DECIDEUR', '#IA']]);

        self::service(Migration20261230100000::class)->migrate();

        $this->assertSame(['#AI', '#DECISION_MAKER'], $this->tagsOf('contacts', $ada));
    }

    public function testAHolderThatAlreadyCarriesTheEnglishNameCarriesItOnce(): void
    {
        [$babbage] = $this->babbageAndAda();
        $this->requestJson('POST', '/api/organizations/'.$babbage.'/tags', ['tags' => ['#ESN', '#IT_SERVICES_FIRM']]);

        self::service(Migration20261230100000::class)->migrate();

        $this->assertSame(['#IT_SERVICES_FIRM'], $this->tagsOf('organizations', $babbage));
    }

    public function testACampaignTargetsTheEnglishNamesOnce(): void
    {
        $campaign = self::stringAt($this->requestJson('POST', '/api/campaigns', ['name' => 'Relance', 'channel' => 'email', 'tags' => ['#ESN', '#IT_SERVICES_FIRM', '#CLIENT'], 'message' => 'Bonjour {firstName}', 'subject' => 'Une question']), 'id');

        self::service(Migration20261230100000::class)->migrate();

        $this->assertSame(['#IT_SERVICES_FIRM', '#CLIENT'], $this->requestJson('GET', '/api/campaigns/'.$campaign)['tags']);
    }

    public function testRunningItAgainChangesNothing(): void
    {
        [$babbage] = $this->babbageAndAda();
        $this->requestJson('POST', '/api/organizations/'.$babbage.'/tags', ['tags' => ['#ESN']]);
        self::service(Migration20261230100000::class)->migrate();
        $migrated = self::tableOf('campaigns')->scan('ACCOUNT#');

        self::service(Migration20261230100000::class)->migrate();

        $this->assertEquals($migrated, self::tableOf('campaigns')->scan('ACCOUNT#'));
    }

    public function testATagPutDuringTheRunIsKept(): void
    {
        [$babbage] = $this->babbageAndAda();
        $this->requestJson('POST', '/api/organizations/'.$babbage.'/tags', ['tags' => ['#ESN']]);
        $read = self::tableOf('campaigns')->scan('ACCOUNT#');
        $this->requestJson('POST', '/api/organizations/'.$babbage.'/tags', ['tags' => ['#RH']]);

        foreach ($read as $item) {
            self::service(StoredTagNames::class)->renameIn($item, ['ESN' => 'IT_SERVICES_FIRM', 'RH' => 'HR']);
        }

        $this->assertSame(['#HR', '#IT_SERVICES_FIRM'], $this->tagsOf('organizations', $babbage));
    }

    public function testOnceRunItIsKeptAmongTheCampaignsTableMigrations(): void
    {
        $migration = self::service(Migration20261230100000::class);

        self::service(Migrations::class)->run($migration);

        $this->assertNotContains($migration, self::service(Migrations::class)->pending());
        $this->assertSame('20261230100000', self::tableOf('campaigns')->item('MIGRATION', '20261230100000')['SK'] ?? null);
    }

    /**
     * @return list<string>
     */
    private function tagsOf(string $holders, string $id): array
    {
        return Typed::strings(array_column(self::recordsAt($this->requestJson('GET', '/api/'.$holders.'/'.$id.'/tags'), 'tags'), 'name'));
    }

    /**
     * @return array{string, string} the organization of the demonstration and its contact
     */
    private function babbageAndAda(): array
    {
        $ada = Typed::documents($this->requestJson('GET', '/api/contacts?q=Lovelace')['items'])[0];

        return [Typed::string(Typed::documents($ada['organizations'])[0]['id']), Typed::string($ada['id'])];
    }
}
