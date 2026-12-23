<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Domain\Exception;

use Prospecter\Core\Connectors\Domain\Model\ContactId;
use Prospecter\Core\SharedKernel\Domain\Exception\NotFound;

/**
 * It never says whether the contact exists, so that a member cannot probe another account's contacts.
 */
final class UnknownContact extends NotFound
{
    public static function withId(ContactId $id): self
    {
        return new self(sprintf('Contact %s not found', $id->value));
    }
}
