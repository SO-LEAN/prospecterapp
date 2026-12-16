<?php

declare(strict_types=1);

namespace App\Prospecting\Resource;

use App\Prospecting\Input\ExchangeInput;
use OpenApi\Attributes as OA;

/**
 * An exchange as an organization's or a contact's follow-up gives it: when and through which channel.
 */
final readonly class FollowUpExchangeResource
{
    public function __construct(
        #[OA\Property(format: 'date-time')]
        public string $at,
        #[OA\Property(enum: ExchangeInput::CHANNELS)]
        public string $channel,
    ) {
    }

    public static function orNone(?\DateTimeImmutable $at, ?string $channel): ?self
    {
        return null === $at || null === $channel ? null : new self($at->format(\DateTimeInterface::ATOM), $channel);
    }
}
