<?php

declare(strict_types=1);

namespace Prospecter\Core\Booking\Domain\Model;

use Prospecter\Core\Booking\Domain\Exception\UnknownTimeZone;

final readonly class HostTimeZone
{
    public function __construct(public string $name)
    {
        if (!in_array($name, \DateTimeZone::listIdentifiers(\DateTimeZone::ALL_WITH_BC), true)) {
            throw UnknownTimeZone::named($name);
        }
    }

    public function clock(): \DateTimeZone
    {
        return new \DateTimeZone($this->name);
    }
}
