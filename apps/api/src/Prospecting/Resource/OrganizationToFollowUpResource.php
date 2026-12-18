<?php

declare(strict_types=1);

namespace App\Prospecting\Resource;

use OpenApi\Attributes as OA;
use Symfony\Component\Serializer\Attribute\SerializedName;

/**
 * An organization to follow up, and why.
 */
final readonly class OrganizationToFollowUpResource
{
    public const array REASONS = ['missedCall', 'quiet'];

    public function __construct(
        public string $id,
        public string $name,
        #[OA\Property(enum: self::REASONS, description: 'missedCall: a call with it was marked or logged missed, and no exchange was done since; quiet: it has had no next step and no exchange held for the days asked')]
        public string $reason,
        #[OA\Property(description: 'The days since its last exchange held, on the reader\'s clock. None without one')]
        public ?int $quietDays,
        #[OA\Property(description: 'Its last exchange done or missed')]
        public ?FollowUpExchangeResource $lastExchange,
        #[OA\Property(format: 'date-time', description: 'When the oldest call missed since its last exchange done was to take place')]
        public ?string $missedCallAt,
        #[SerializedName('_links')]
        public OrganizationToFollowUpLinksResource $links,
    ) {
    }
}
