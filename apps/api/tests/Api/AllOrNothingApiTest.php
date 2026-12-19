<?php

declare(strict_types=1);

namespace Tests\App\Api;

use App\Shared\Persistence\ConditionFailed;
use Aws\Command;
use Aws\DynamoDb\Exception\DynamoDbException;
use PHPUnit\Framework\Attributes\Group;
use Prospecter\Core\SharedKernel\Domain\Exception\NotPossibleInItsState;
use Psr\Log\LogLevel;
use Tests\App\Base\ApiTestCase;
use Tests\App\Base\ReadsResources;
use Tests\App\Double\ConcernedOrganizations;
use Tests\App\Double\EmailTakenMeanwhile;
use Tests\App\Double\FailingReaction;
use Tests\App\Double\InMemoryLogger;

/**
 * A command writes all or nothing. Its reactions run once it is written, each command of theirs in its own transaction,
 * as the worker runs them (ADR 0243): a reaction that throws leaves the command written, and is logged.
 */
#[Group('api')]
class AllOrNothingApiTest extends ApiTestCase
{
    use ReadsResources;

    private string $organization;

    protected function setUp(): void
    {
        parent::setUp();
        $this->client->disableReboot();
        $this->login();
        $this->organization = self::stringAt($this->requestJson('POST', '/api/organizations', ['legalIdentity' => ['corporateName' => 'ACME']]), 'id');
    }

    public function testAReactionThatRefusesLeavesTheCommandWritten(): void
    {
        $this->reaction()->failWith(NotPossibleInItsState::because('Refused by the reaction'));

        $this->requestJson('PATCH', '/api/organizations/'.$this->organization.'/observations', ['observations' => 'Rappeler lundi']);

        $this->assertResponseIsSuccessful();
        $this->assertTheObservationsAreWritten();
    }

    public function testAReactionsRefusalIsLoggedWithItsEventAndItsReason(): void
    {
        $this->reaction()->failWith(NotPossibleInItsState::because('Refused by the reaction'));

        $this->requestJson('PATCH', '/api/organizations/'.$this->organization.'/observations', ['observations' => 'Rappeler lundi']);

        [$logged] = $this->errorsLogged();
        $this->assertSame(
            ['message' => 'Refused by the reaction', 'detailType' => 'ObservationsWritten.v1', 'reason' => 'notPossibleInItsState', 'field' => ''],
            array_intersect_key($logged['context'], array_flip(['message', 'detailType', 'reason', 'field'])),
        );
        $this->assertIsString($logged['context']['eventId'] ?? null);
        $this->assertIsString($logged['context']['correlationId'] ?? null);
    }

    public function testAReactionThatFailsLeavesTheCommandWritten(): void
    {
        $this->reaction()->failWith(new \RuntimeException('The reaction failed'));

        $this->requestJson('PATCH', '/api/organizations/'.$this->organization.'/observations', ['observations' => 'Rappeler lundi']);

        $this->assertResponseIsSuccessful();
        $this->assertTheObservationsAreWritten();
        $this->assertSame(['The reaction failed'], array_map(static fn (array $record): mixed => $record['context']['message'] ?? null, $this->errorsLogged()));
    }

    public function testAPolicyThatCannotReadLeavesTheCommandWritten(): void
    {
        self::service(ConcernedOrganizations::class)->failReadingWith(new \RuntimeException('The read model does not answer'));

        $this->requestJson('PATCH', '/api/organizations/'.$this->organization.'/observations', ['observations' => 'Rappeler lundi']);

        $this->assertResponseIsSuccessful();
        $this->assertTheObservationsAreWritten();
    }

    public function testAReactionsCommandThatFailsLetsTheOthersRun(): void
    {
        [$first, $second] = [self::newIdentity(), self::newIdentity()];
        self::service(ConcernedOrganizations::class)->are([$first, $second]);
        $this->reaction()->failFor($first, new \RuntimeException('The table does not answer'));

        $this->requestJson('PATCH', '/api/organizations/'.$this->organization.'/observations', ['observations' => 'Rappeler lundi']);

        $this->assertResponseIsSuccessful();
        $this->assertEquals([$this->organization => 1, $first => 1, $second => 1], $this->reaction()->callsFor);
    }

    public function testAReactionsCommandThatConflictsIsAppliedAgainFromItsReads(): void
    {
        $this->reaction()->failWith(self::conflict(), times: 3);

        $this->requestJson('PATCH', '/api/organizations/'.$this->organization.'/observations', ['observations' => 'Rappeler lundi']);

        $this->assertResponseIsSuccessful();
        $this->assertSame(4, $this->reaction()->calls);
    }

    public function testStoppingToProspectAnOrganizationWithFortyExchangesErasesEachInItsOwnTransaction(): void
    {
        $exchanges = array_map(fn (): string => self::stringAt($this->requestJson('POST', '/api/organizations/'.$this->organization.'/exchanges', ['exchange' => ['channel' => 'call', 'direction' => 'inbound']]), 'items', 0, 'exchange', 'id'), range(1, 40));

        $this->requestJson('DELETE', '/api/organizations/'.$this->organization);

        $this->assertResponseStatusCodeSame(204);
        $this->requestJson('GET', '/api/exchanges/'.array_last($exchanges));
        $this->assertResponseStatusCodeSame(404);
    }

    public function testAnEmailTakenMeanwhileIsRefusedAtTheCommitWhichWritesNothing(): void
    {
        $grace = self::stringAt($this->requestJson('POST', '/api/contacts', ['name' => ['firstName' => 'Grace', 'lastName' => 'Hopper'], 'organizationIds' => [$this->organization]]), 'id');
        $this->emailTakenMeanwhile()->takeTheNextEmail();
        $before = $this->requestJson('GET', '/api/contacts/'.$grace)['contactDetails'];

        $problem = $this->requestJson('PATCH', '/api/contacts/'.$grace.'/contact-details', ['email' => 'grace@example.com']);

        $this->assertResponseStatusCodeSame(422);
        $this->assertSame('emailAlreadyUsed', $problem['reason']);
        $this->assertSame($before, $this->requestJson('GET', '/api/contacts/'.$grace)['contactDetails']);
    }

    private function assertTheObservationsAreWritten(): void
    {
        $this->assertSame('Rappeler lundi', $this->requestJson('GET', '/api/organizations/'.$this->organization)['observations']);
    }

    /**
     * @return list<array{level: mixed, message: string, context: array<string, mixed>}>
     */
    private function errorsLogged(): array
    {
        return array_values(array_filter(self::service(InMemoryLogger::class)->records, static fn (array $record): bool => LogLevel::ERROR === $record['level']));
    }

    private static function conflict(): ConditionFailed
    {
        return ConditionFailed::in(new DynamoDbException('Transaction cancelled', new Command('TransactWriteItems'), ['code' => 'TransactionCanceledException', 'body' => ['CancellationReasons' => [['Code' => 'TransactionConflict']]]]));
    }

    private function emailTakenMeanwhile(): EmailTakenMeanwhile
    {
        return self::service(EmailTakenMeanwhile::class);
    }

    private function reaction(): FailingReaction
    {
        return self::service(FailingReaction::class);
    }
}
