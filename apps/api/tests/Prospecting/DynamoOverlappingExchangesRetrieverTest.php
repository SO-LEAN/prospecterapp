<?php

declare(strict_types=1);

namespace Tests\App\Prospecting;

use Prospecter\Core\Prospecting\Application\Agenda\OverlappingExchanges;
use Prospecter\Core\Prospecting\Application\ExchangeInTimeline;
use Prospecter\Core\Prospecting\Application\Port\OverlappingExchangesRetriever;
use Prospecter\Core\Prospecting\Domain\Model\Channel;
use Prospecter\Core\Prospecting\Domain\Model\ContactCorrespondent;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\Duration;
use Prospecter\Core\Prospecting\Domain\Model\Exchange;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeFacts;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeId;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationCorrespondent;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\Prospecting\Domain\Model\Prospector;
use Prospecter\Core\Prospecting\Domain\Model\Slot;
use Prospecter\Core\Prospecting\Domain\Repository\ExchangeRepository;
use Prospecter\Core\SharedKernel\Domain\Gesture\Gesture;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Tests\App\Base\ApiTestCase;

/**
 * The exchanges a member planned near a slot, read from their agenda with who they are with: an exchange with an
 * organization no longer known is left out.
 */
class DynamoOverlappingExchangesRetrieverTest extends ApiTestCase
{
    private const string NOW = '2026-11-13 10:00 UTC';

    private Prospector $me;

    protected function setUp(): void
    {
        parent::setUp();
        $this->me = new Prospector(new MemberId(self::newIdentity()), new AccountId(self::newIdentity()), managesPersonalData: true);
    }

    public function testTheExchangesPlannedFromTheEarliestStartOfAnOverlapToTheSlotsEndWithAKnownInterlocutor(): void
    {
        $this->planned('2026-11-17 05:59 UTC', self::withAContact());
        $earliest = $this->planned('2026-11-17 06:01 UTC', self::withAContact());
        $sooner = $this->planned('2026-11-17 13:50 UTC', self::withAContact());
        $this->planned('2026-11-17 14:10 UTC', new OrganizationCorrespondent(new OrganizationId(self::newIdentity())));
        $this->planned('2026-11-17 14:30 UTC', self::withAContact());

        $near = $this->near('2026-11-17 14:00 UTC');

        $this->assertSame([$earliest->id()->value, $sooner->id()->value], array_map(static fn (ExchangeInTimeline $exchange): string => $exchange->id, $near->planned));
    }

    private function near(string $startsAt): OverlappingExchanges
    {
        return self::service(OverlappingExchangesRetriever::class)->near($this->me, new Slot(new \DateTimeImmutable($startsAt), Duration::inMinutes(30)));
    }

    private static function withAContact(): ContactCorrespondent
    {
        return new ContactCorrespondent(new ContactId(self::newIdentity()), [new OrganizationId(self::newIdentity())]);
    }

    private function planned(string $at, ContactCorrespondent|OrganizationCorrespondent $correspondent): Exchange
    {
        $facts = ExchangeFacts::planned(Channel::Meeting, new \DateTimeImmutable($at), Duration::inMinutes(30), null);
        $exchange = Exchange::planned(new Gesture($this->me->accountId, $this->me->id, new \DateTimeImmutable(self::NOW)), new ExchangeId(self::newIdentity()), $correspondent, $facts);
        self::service(ExchangeRepository::class)->save($exchange);

        return $exchange;
    }
}
