<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Domain\Event;

/**
 * An administrator named the topic through which their account's mailboxes notify Prospecter (ADR 0154).
 */
final readonly class MailboxNotificationsConfigured extends ClientEvent
{
}
