<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Rule;

/**
 * Once its contact is forgotten, an exchange may still hold their personal data. Its text holds them until a member
 * declares it redacted. Its files hold them until a member removes them (ADR 0079). The exchange and its reading both
 * ask this rule (ADR 0088).
 */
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

    /**
     * A member redacts a file by removing it.
     */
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
