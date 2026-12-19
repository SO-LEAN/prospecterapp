<?php

declare(strict_types=1);

namespace App\Connectors\Input;

use OpenApi\Attributes as OA;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * How far back a Gmail catch-up reads the mailbox. The core decides which periods exist (ADR 0176).
 */
final readonly class MailCatchUpInput
{
    public const array PERIODS = ['last12Months', 'last24Months', 'last36Months', 'wholeMailbox'];

    public function __construct(
        #[Assert\NotBlank]
        #[OA\Property(enum: self::PERIODS, description: 'The last 12, 24 or 36 months, or the whole mailbox')]
        public ?string $period = null,
    ) {
    }
}
