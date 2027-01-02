<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Domain\Model;

use Prospecter\Core\SharedKernel\Domain\Contact\Email;
use Prospecter\Core\SharedKernel\Domain\Contact\PhoneNumber;
use Prospecter\Core\SharedKernel\Domain\Language\Language;

/**
 * For a call, `calledAt` is the number that the holder calls the guest at, and `calledBy` the holder's first name.
 * `language` is the one the guest reads their invitation in.
 */
final readonly class Guest
{
    public function __construct(
        public Email $email,
        public Language $language,
        public ?PhoneNumber $calledAt = null,
        public ?string $calledBy = null,
        public bool $isTold = true,
    ) {
    }
}
