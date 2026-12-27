<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Rule;

use Prospecter\Core\Prospecting\Domain\Model\Exchange;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeIntent;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeSituation;
use Prospecter\Core\Prospecting\Domain\Model\ExchangeStatus;

final class ExchangePossibilities
{
    /**
     * @return list<ExchangeIntent>
     */
    #[\NoDiscard]
    public static function given(ExchangeSituation $situation): array
    {
        $handled = ExchangeStatus::Planned === $situation->status && $situation->heldByTheMember;

        return array_values(array_filter(ExchangeIntent::cases(), static fn (ExchangeIntent $intent): bool => match ($intent) {
            ExchangeIntent::CorrectExchange => self::happened($situation->status),
            ExchangeIntent::CorrectVenue => $situation->channel->hasAVenue(),
            ExchangeIntent::AttachFile => $situation->attachments < Exchange::MOST_ATTACHMENTS,
            ExchangeIntent::Redact => $situation->awaitsRedaction,
            ExchangeIntent::MarkExchangeDone, ExchangeIntent::MarkExchangeMissed => $handled && $situation->due,
            ExchangeIntent::MoveExchange, ExchangeIntent::CancelExchange => $handled,
            ExchangeIntent::MoveExchangeBack => $handled && $situation->formerMomentToCome,
            default => true,
        }));
    }

    private static function happened(ExchangeStatus $status): bool
    {
        return in_array($status, [ExchangeStatus::Done, ExchangeStatus::Missed], true);
    }
}
