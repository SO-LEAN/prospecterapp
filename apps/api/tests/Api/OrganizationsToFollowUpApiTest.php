<?php

declare(strict_types=1);

namespace Tests\App\Api;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Prospecter\Core\Accounts\Domain\Model\Role;
use Prospecter\Core\Prospecting\Application\Organization\RebuildFollowUps\RebuildFollowUps;
use Prospecter\Core\Prospecting\Application\Organization\RebuildFollowUps\RebuildFollowUpsHandler;
use Prospecter\Core\Prospecting\Domain\Model\Channel;
use Prospecter\Core\Prospecting\Domain\Model\Duration;
use Prospecter\Core\Prospecting\Domain\Model\Exchange;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeFacts;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeId;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationCorrespondent;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Repository\ExchangeRepository;
use Prospecter\Core\SharedKernel\Domain\Gesture\Gesture;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Tests\App\Base\ApiTestCase;
use Tests\App\Base\ReadsResources;

/**
 * The organizations the signed-in member's account should follow up. The tests' clock reads 2026-10-15 09:00 UTC.
 */
#[Group('api')]
class OrganizationsToFollowUpApiTest extends ApiTestCase
{
    use ReadsResources;

    private const string TO_FOLLOW_UP = '/api/me/organizations-to-follow-up';

    protected function setUp(): void
    {
        parent::setUp();
        $this->login();
    }

    public function testAnOrganizationQuietWithoutANextStepIsToFollowUpWithItsLastExchange(): void
    {
        $acme = $this->anOrganization('ACME');
        $this->noteACall($acme, '2026-10-01T09:00:00+00:00');

        $answer = $this->requestJson('GET', self::TO_FOLLOW_UP);

        $this->assertResponseStatusCodeSame(200);
        $this->assertSame(14, $answer['quietForDays']);
        $this->assertSame([
            'id' => $acme,
            'name' => 'ACME',
            'reason' => 'quiet',
            'quietDays' => 14,
            'lastExchange' => ['at' => '2026-10-01T09:00:00+00:00', 'channel' => 'call'],
            'missedCallAt' => null,
            '_links' => ['organization' => ['href' => '/api/organizations/'.$acme, 'method' => 'GET']],
        ], $this->itemOf($answer, $acme));
        $this->assertSame(['href' => self::TO_FOLLOW_UP, 'method' => 'GET'], self::valueAt($answer, '_links', 'self'));
    }

    public function testACallLoggedMissedIsAMissedCall(): void
    {
        $kiabi = $this->anOrganization('Kiabi');
        $this->noteACall($kiabi, '2026-10-14T16:00:00+00:00', missed: true);

        $item = $this->itemOf($this->requestJson('GET', self::TO_FOLLOW_UP), $kiabi);

        $this->assertSame(['missedCall', '2026-10-14T16:00:00+00:00', ['at' => '2026-10-14T16:00:00+00:00', 'channel' => 'call']], [$item['reason'], $item['missedCallAt'], $item['lastExchange']]);
    }

    public function testACallPlannedAndNeverMarkedIsNoMissedCall(): void
    {
        $kiabi = $this->anOrganization('Kiabi');
        $this->plannedCall($kiabi, '2026-10-14T16:00:00+00:00');

        $this->assertNotContains($kiabi, array_column(self::recordsAt($this->requestJson('GET', self::TO_FOLLOW_UP), 'items'), 'id'));
    }

    public function testTheMemberAsksForAnotherThresholdAndTheLinksKeepIt(): void
    {
        $acme = $this->anOrganization('ACME');
        $this->noteACall($acme, '2026-10-08T09:00:00+00:00');

        $answer = $this->requestJson('GET', self::TO_FOLLOW_UP.'?quietForDays=7');

        $this->assertSame([7, 7], [$answer['quietForDays'], $this->itemOf($answer, $acme)['quietDays']]);
        $this->assertSame(self::TO_FOLLOW_UP.'?quietForDays=7', self::stringAt($answer, '_links', 'self', 'href'));
    }

    public function testAThresholdBelowOneDayIsRefused(): void
    {
        $refused = $this->requestJson('GET', self::TO_FOLLOW_UP.'?quietForDays=0');

        $this->assertResponseStatusCodeSame(422);
        $this->assertSame(['quietForDays'], $this->violatedFields($refused));
    }

    public function testTheTimeZoneOfTheReaderIsOneOfTheWorld(): void
    {
        $refused = $this->requestJson('GET', self::TO_FOLLOW_UP.'?timeZone=Mars/Olympus');

        $this->assertResponseStatusCodeSame(422);
        $this->assertSame(['timeZone'], $this->violatedFields($refused));
    }

    /**
     * @param list<Role> $roles
     */
    #[DataProvider('everyProspector')]
    public function testEveryProspectorReadsTheAccountsOrganizationsToFollowUp(string $member, array $roles): void
    {
        $acme = $this->anOrganization('ACME');
        $this->noteACall($acme, '2026-10-01T09:00:00+00:00');
        $this->login($this->aMemberOfTheFixtures($member, ...$roles));

        $this->assertSame('quiet', $this->itemOf($this->requestJson('GET', self::TO_FOLLOW_UP), $acme)['reason']);
    }

    /**
     * @return iterable<string, array{string, list<Role>}>
     */
    public static function everyProspector(): iterable
    {
        yield 'with the right to manage personal data' => ['prospector', [Role::User, Role::Prospector, Role::PersonalData]];
        yield 'without the right to manage personal data' => ['prospector-without-the-right', [Role::User, Role::Prospector]];
        yield 'an administrator' => ['administrator', [Role::Prospector, Role::Admin]];
    }

    public function testAMemberWhoIsNoProspectorIsRefused(): void
    {
        $this->login($this->aMemberOfTheFixtures('assistant', Role::User));

        $problem = $this->requestJson('GET', self::TO_FOLLOW_UP);

        $this->assertResponseStatusCodeSame(403);
        $this->assertSame('roleNotAllowed', $problem['reason']);
    }

    public function testAnotherAccountsOrganizationIsNotToFollowUp(): void
    {
        $acme = $this->anOrganization('ACME');
        $this->noteACall($acme, '2026-10-01T09:00:00+00:00');
        $this->login($this->aMemberOfAnotherAccount('stranger'));

        $this->assertNotContains($acme, array_column(self::recordsAt($this->requestJson('GET', self::TO_FOLLOW_UP), 'items'), 'id'));
    }

    /**
     * @param array<array-key, mixed> $answer
     *
     * @return array<array-key, mixed>
     */
    private function itemOf(array $answer, string $organization): array
    {
        $item = array_find(self::recordsAt($answer, 'items'), static fn (array $item): bool => $organization === $item['id']);
        $this->assertNotNull($item, sprintf('%s is not to follow up', $organization));

        return $item;
    }

    private function anOrganization(string $name): string
    {
        return self::stringAt($this->requestJson('POST', '/api/organizations', ['legalIdentity' => ['corporateName' => $name]]), 'id');
    }

    private function noteACall(string $organization, string $occurredAt, bool $missed = false): void
    {
        $this->requestJson('POST', '/api/organizations/'.$organization.'/exchanges', ['exchange' => ['channel' => 'call', 'direction' => 'outbound', 'occurredAt' => $occurredAt, 'missed' => $missed]]);
        $this->assertResponseStatusCodeSame(201);
    }

    /**
     * Planned two days before, so that its moment has passed at the tests' clock. The follow-ups are then recomputed,
     * as no member's gesture planned it.
     */
    private function plannedCall(string $organization, string $at): void
    {
        $facts = ExchangeFacts::planned(Channel::Call, new \DateTimeImmutable($at), Duration::inMinutes(null), null);
        $gesture = new Gesture($this->accountOfTheFixtures(), new MemberId($this->memberIdOf('prospector-user')), new \DateTimeImmutable('2026-10-13 09:00 UTC'));
        self::service(ExchangeRepository::class)->save(Exchange::planned($gesture, new ExchangeId(self::newIdentity()), new OrganizationCorrespondent(new OrganizationId($organization)), $facts));
        self::service(RebuildFollowUpsHandler::class)(new RebuildFollowUps(new \DateTimeImmutable('2026-10-15 09:00 UTC')));
    }
}
