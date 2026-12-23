<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Rule;

final class ExchangeConformity
{
    #[\NoDiscard]
    public static function awaitsRedaction(bool $contactForgotten, bool $declaredConform): bool
    {
        return $contactForgotten && !$declaredConform;
    }

    #[\NoDiscard]
    public static function isTextToRedact(bool $hasText, bool $contactForgotten, bool $declaredConform): bool
    {
        return $hasText && self::awaitsRedaction($contactForgotten, $declaredConform);
    }

    #[\NoDiscard]
    public static function areAttachmentsToRedact(bool $contactForgotten): bool
    {
        return $contactForgotten;
    }

    #[\NoDiscard]
    public static function isToRedact(bool $contactForgotten, bool $declaredConform, bool $hasAttachments): bool
    {
        return self::awaitsRedaction($contactForgotten, $declaredConform) || (self::areAttachmentsToRedact($contactForgotten) && $hasAttachments);
    }
}
