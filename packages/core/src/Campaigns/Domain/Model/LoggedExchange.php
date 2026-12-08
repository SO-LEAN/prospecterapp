<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Domain\Model;

/**
 * An exchange of the campaign that Prospecting logged with a recipient, read before Campaigns processes the recipient
 * from its facts (ADR 0195, 0261). Its moment is when the exchange happens.
 */
final readonly class LoggedExchange
{
    public function __construct(
        public ContactId $contact,
        public \DateTimeImmutable $at,
    ) {
    }
}
