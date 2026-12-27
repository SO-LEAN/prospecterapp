<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Model;

enum ContactPresence: string
{
    case Present = 'present';
    case Removed = 'removed';
    case Forgotten = 'forgotten';

    public static function ofTheContact(bool $hasAContact, bool $forgotten): ?self
    {
        if (!$hasAContact) {
            return null;
        }

        return $forgotten ? self::Forgotten : self::Present;
    }

    public static function inTheOrganization(bool $hasAContact, bool $forgotten, bool $stillItsContact): ?self
    {
        $presence = self::ofTheContact($hasAContact, $forgotten);

        return self::Present === $presence && !$stillItsContact ? self::Removed : $presence;
    }
}
