<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Domain\Event;

/**
 * The provider refused the push for good. The holder decides whether to push the exchange again.
 */
final readonly class PushRefused extends CalendarEntryEvent
{
}
