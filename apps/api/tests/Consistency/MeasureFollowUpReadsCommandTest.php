<?php

declare(strict_types=1);

namespace Tests\App\Consistency;

use App\Demo\DemoData;
use App\Prospecting\Persistence\FollowUpKeys;
use App\Shared\Typed;
use Prospecter\Core\Accounts\Domain\Model\Account;
use Prospecter\Core\Accounts\Domain\Repository\AccountRepository;
use Prospecter\Core\SharedKernel\Domain\Company\LegalIdentity;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;
use Tests\App\Base\ApiTestCase;

/**
 * `app:follow-ups:measure` tells how large the accounts are, and what it costs to read the largest account's follow-ups,
 * alone and through the lists that load them all. The demonstration: SOLEAN IT prospects Babbage & Co; each test adds
 * Initech, an account without an organization.
 */
class MeasureFollowUpReadsCommandTest extends ApiTestCase
{
    private const string INITECH = '01900000-0000-7000-8000-0000000000b2';

    protected function setUp(): void
    {
        parent::setUp();
        self::service(AccountRepository::class)->save(Account::open(new AccountId(self::INITECH), new LegalIdentity('Initech', 'SAS'), new \DateTimeImmutable('2026-10-14 09:00')));
    }

    public function testItSumsUpTheAccountsSizes(): void
    {
        $this->login();
        $this->requestJson('POST', '/api/organizations', ['legalIdentity' => ['corporateName' => 'ACME']]);
        $this->requestJson('POST', '/api/organizations', ['legalIdentity' => ['corporateName' => 'Globex']]);

        $display = $this->measure();

        $this->assertStringContainsString('2 account(s); the largest is '.DemoData::SOLEAN_IT, $display);
        $this->assertStringContainsString('Largest 3 3', $display, 'Babbage & Co, ACME and Globex, each with its follow-up');
        $this->assertStringContainsString('Median 1.5 1.5', $display, 'between SOLEAN IT and Initech');
        $this->assertStringContainsString('Total 3 3', $display);
    }

    public function testItMeasuresTheReadOfTheLargestAccountsFollowUps(): void
    {
        $this->assertMatchesRegularExpression('/ Its follow-ups \d+\.\d 1 1 /', $this->measure(), 'one consistent query of one small follow-up: one request, one capacity unit');
    }

    public function testItMeasuresTheListsThatReadTheLargestAccountsFollowUpsAsOneOfItsMembers(): void
    {
        $display = $this->measure();

        foreach (['Organizations by last exchange', 'Who to follow up', 'What is to process'] as $read) {
            $this->assertMatchesRegularExpression('/ '.$read.' \d+\.\d [1-9]\d* \d+(\.\d+)? /', $display);
        }
        $this->assertStringNotContainsString('Lovelace', $display, 'the contact of Babbage & Co, whom the dashboard names');
    }

    public function testALargestAccountWithoutMemberHasOnlyItsFollowUpsRead(): void
    {
        $table = self::tableOf('prospecting');
        $babbagesFollowUp = $table->query(FollowUpKeys::ofAccount(DemoData::SOLEAN_IT))[0]['followUp'];
        $table->batch([
            ['PK' => FollowUpKeys::ofAccount(self::INITECH), 'SK' => FollowUpKeys::organization('umbrella'), 'followUp' => $babbagesFollowUp],
            ['PK' => FollowUpKeys::ofAccount(self::INITECH), 'SK' => FollowUpKeys::organization('hooli'), 'followUp' => $babbagesFollowUp],
        ]);

        $display = $this->measure();

        $this->assertStringContainsString('the largest is '.self::INITECH, $display);
        $this->assertMatchesRegularExpression('/ Its follow-ups \d+\.\d 1 1 /', $display, 'one consistent query of two small follow-ups: one request, one capacity unit');
        $this->assertStringContainsString('No member of the largest account to read its lists as.', $display);
        $this->assertStringNotContainsString('Who to follow up', $display);
    }

    private function measure(): string
    {
        $tester = new CommandTester(new Application(self::$kernel ?? self::bootKernel())->find('app:follow-ups:measure'));
        $tester->execute([]);
        $tester->assertCommandIsSuccessful();

        return Typed::string(preg_replace('/\s+/', ' ', $tester->getDisplay()));
    }
}
