<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Domain\Model;

final readonly class LoggedExchange
{
    public function __construct(
        public ContactId $contact,
        public \DateTimeImmutable $at,
    ) {
    }
}
