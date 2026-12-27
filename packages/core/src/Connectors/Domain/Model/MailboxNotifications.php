<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Domain\Model;

use Prospecter\Core\Connectors\Domain\Exception\InvalidTopic;
use Prospecter\Core\SharedKernel\Domain\Contact\Email;

/**
 * `pushAccount` is the service account that pushes what the mailboxes publish to the topic (ADR 0154).
 */
final readonly class MailboxNotifications
{
    private const string FULL_NAME = '#^projects/[^/]+/topics/[^/]+$#';

    /**
     * @throws InvalidTopic
     */
    public function __construct(
        public string $topic,
        public Email $pushAccount,
    ) {
        if (1 !== preg_match(self::FULL_NAME, $topic)) {
            throw InvalidTopic::inFull();
        }
    }
}
