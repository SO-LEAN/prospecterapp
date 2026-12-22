<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Domain\Model;

use Prospecter\Core\Campaigns\Domain\Exception\UnknownMessageMode;

enum MessageMode: string
{
    case AsIs = 'asIs';
    case Adapted = 'adapted';

    /**
     * @throws UnknownMessageMode
     */
    public static function named(?string $name): self
    {
        return null === $name ? self::AsIs : self::tryFrom($name) ?? throw UnknownMessageMode::named($name);
    }
}
