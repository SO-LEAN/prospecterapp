<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Domain\Event;

/**
 * An administrator removed the topic through which their account's mailboxes notified Prospecter. The e-mail import
 * is no longer offered.
 */
final readonly class MailboxNotificationsStopped extends ClientEvent
{
}
