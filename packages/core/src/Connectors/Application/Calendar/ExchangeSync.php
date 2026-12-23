<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Application\Calendar;

/**
 * The state is `pending`, `synced` or `failed` (ADR 0133). The reason of a failed push is the provider's refusal
 * (`calendarRefusedThePush`). The reason of a pending push may be `toReconnect`.
 */
final readonly class ExchangeSync
{
    private const string TO_RECONNECT = 'toReconnect';
    private const string PENDING = 'pending';

    public function __construct(
        public string $provider,
        public string $state,
        public ?\DateTimeImmutable $at,
        public ?string $reason,
    ) {
    }

    public static function pending(string $provider, ?\DateTimeImmutable $since, bool $connected): self
    {
        return new self($provider, self::PENDING, $since, $connected ? null : self::TO_RECONNECT);
    }

    public function withMyConnection(bool $connected): self
    {
        return self::PENDING === $this->state ? self::pending($this->provider, $this->at, $connected) : $this;
    }
}
