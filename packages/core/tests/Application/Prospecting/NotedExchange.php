<?php

declare(strict_types=1);

namespace Tests\Core\Application\Prospecting;

use Prospecter\Core\Prospecting\Domain\Model\Channel;
use Prospecter\Core\Prospecting\Domain\Model\ContactCorrespondent;
use Prospecter\Core\Prospecting\Domain\Model\ContactId;
use Prospecter\Core\Prospecting\Domain\Model\Direction;
use Prospecter\Core\Prospecting\Domain\Model\Exchange;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeFacts;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeId;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeStatus;
use Prospecter\Core\Prospecting\Domain\Model\Noting;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Prospecter\Core\SharedKernel\Domain\Gesture\Gesture;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * An exchange a policy's test reads through its retriever's double: a call the member logged with the contact. Its
 * text is its id, so that no two exchanges share a fingerprint (ADR 0166).
 */
final class NotedExchange
{
    private const string AT = '2026-11-20 09:00 UTC';

    /**
     * @param list<string> $keptFor the organizations that keep it, none for an exchange with a contact to attach
     */
    public static function with(string $id, ContactId $contact, string $accountId, string $memberId, array $keptFor = []): Exchange
    {
        $gesture = new Gesture(new AccountId($accountId), new MemberId($memberId), new \DateTimeImmutable(self::AT));
        $correspondent = new ContactCorrespondent($contact, array_map(static fn (string $organization): OrganizationId => new OrganizationId($organization), $keptFor));

        return Exchange::noted($gesture, new ExchangeId($id), $correspondent, Noting::of(new ExchangeFacts(Channel::Call, Direction::Inbound, new \DateTimeImmutable(self::AT), $id), ExchangeStatus::Done));
    }
}
