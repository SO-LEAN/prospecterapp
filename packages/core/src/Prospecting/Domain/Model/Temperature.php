<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Model;

enum Temperature: string
{
    case Hot = 'hot';
    case Warm = 'warm';
    case Mild = 'mild';
    case Cool = 'cool';
    case Cold = 'cold';
    case None = 'none';

    private const int WARM_FOR_DAYS = 15;
    private const string MILD_FOR = '-1 month';
    private const string COOL_FOR = '-3 months';

    public static function of(bool $opportunityOpen, ?\DateTimeImmutable $lastConversation, \DateTimeImmutable $asOf): self
    {
        return $opportunityOpen ? self::Hot : self::since($lastConversation, $asOf);
    }

    public static function since(?\DateTimeImmutable $lastConversation, \DateTimeImmutable $asOf): self
    {
        if (null === $lastConversation) {
            return self::None;
        }

        $day = self::dayOf($lastConversation->setTimezone($asOf->getTimezone()));
        $today = self::dayOf($asOf);

        return match (true) {
            $day > $today->modify(sprintf('-%d days', self::WARM_FOR_DAYS)) => self::Warm,
            $day >= $today->modify(self::MILD_FOR) => self::Mild,
            $day >= $today->modify(self::COOL_FOR) => self::Cool,
            default => self::Cold,
        };
    }

    public function conversationsAt(\DateTimeImmutable $asOf): ?ConversationPeriod
    {
        $startOfDay = static fn (?string $daysAgo): ?\DateTimeImmutable => null === $daysAgo ? null : new \DateTimeImmutable(self::dayOf($asOf)->modify($daysAgo)->format('Y-m-d'), $asOf->getTimezone());
        $warmSince = sprintf('-%d days', self::WARM_FOR_DAYS - 1);

        return match ($this) {
            self::Warm => new ConversationPeriod($startOfDay($warmSince), null),
            self::Mild => new ConversationPeriod($startOfDay(self::MILD_FOR), $startOfDay($warmSince)),
            self::Cool => new ConversationPeriod($startOfDay(self::COOL_FOR), $startOfDay(self::MILD_FOR)),
            self::Cold => new ConversationPeriod(null, $startOfDay(self::COOL_FOR)),
            default => null,
        };
    }

    private static function dayOf(\DateTimeImmutable $moment): \DateTimeImmutable
    {
        return new \DateTimeImmutable($moment->format('Y-m-d'), new \DateTimeZone('UTC'));
    }

    public function coldness(): int
    {
        return (int) array_search($this, self::cases(), true);
    }
}
