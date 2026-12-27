<?php

declare(strict_types=1);

namespace App\Shared\Messaging;

/**
 * The bus rule that invoked the worker comes from an older or newer version, so nothing reacts.
 */
final class UnknownSubscription extends \RuntimeException
{
    public static function named(string $name): self
    {
        return new self(sprintf('No subscription %s is declared in config/subscriptions.json', $name));
    }

    public static function notListeningTo(string $name, string $detailType): self
    {
        return new self(sprintf('The subscription %s of config/subscriptions.json does not listen to %s', $name, $detailType));
    }
}
