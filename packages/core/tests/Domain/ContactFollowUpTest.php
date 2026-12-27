<?php

declare(strict_types=1);

namespace Tests\Core\Domain;

use PHPUnit\Framework\TestCase;
use Prospecter\Core\Prospecting\Domain\Model\Channel;
use Prospecter\Core\Prospecting\Domain\Model\ContactFollowUp;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\Direction;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeId;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeStatus;
use Prospecter\Core\Prospecting\Domain\Model\Temperature;
use Prospecter\Core\Prospecting\Domain\Model\TrackedExchange;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;

final class ContactFollowUpTest extends TestCase
{
    private const string READING = '2026-11-20 10:00';

    public function testItsTemperatureFollowsItsLastConversationNotAMessageSentSince(): void
    {
        $followUp = ContactFollowUp::of(new AccountId('0193a000-0000-7000-8000-00000000000a'), new ContactId('0193a000-0000-7000-8000-00000000000b'), [
            $this->exchange('2026-10-01 09:00', Channel::Call),
            $this->exchange('2026-11-19 09:00', Channel::Email),
        ]);

        $this->assertSame(Temperature::Cool, $followUp->temperatureAsOf(new \DateTimeImmutable(self::READING)));
    }

    private function exchange(string $at, Channel $channel): TrackedExchange
    {
        return new TrackedExchange(new ExchangeId('0193a000-0000-7000-8000-'.substr(md5($at), 0, 12)), ExchangeStatus::Done, new \DateTimeImmutable($at), $channel, Direction::Outbound);
    }
}
