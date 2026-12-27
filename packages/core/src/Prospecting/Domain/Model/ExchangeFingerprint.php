<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Model;

/** The fingerprint is hashed, so that what was said stays out of it (ADR 0166). */
final readonly class ExchangeFingerprint
{
    private const string HASH = 'sha256';
    private const string SEPARATOR = '#';
    private const string EMAIL = 'email';
    private const string LINKEDIN_CONVERSATION = 'linkedInConversation';

    private function __construct(public string $value)
    {
    }

    public static function ofEmail(string $identity, ContactId|OrganizationId $correspondent): self
    {
        return self::of(self::EMAIL, $identity, $correspondent->value);
    }

    public static function ofLinkedInMessage(string $conversation, Direction $direction, \DateTimeImmutable $at, ?string $text): self
    {
        return self::of(self::LINKEDIN_CONVERSATION, $conversation, $direction->value, self::minuteOf($at), self::normalized($text));
    }

    public static function ofMessage(ExchangeFacts $facts, ContactId|OrganizationId $correspondent): self
    {
        return self::of($facts->channel->value, $correspondent->value, $facts->direction->value, self::minuteOf($facts->occurredAt), self::normalized($facts->text));
    }

    private static function of(string ...$parts): self
    {
        return new self(hash(self::HASH, implode(self::SEPARATOR, $parts)));
    }

    private static function minuteOf(\DateTimeImmutable $at): string
    {
        return $at->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d\TH:i');
    }

    private static function normalized(?string $text): string
    {
        return trim((string) preg_replace(['/\p{P}+/u', '/\s+/u'], ['', ' '], mb_strtolower((string) $text)));
    }
}
