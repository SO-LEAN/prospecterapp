<?php

declare(strict_types=1);

namespace App\Prospecting\Resource;

use OpenApi\Attributes as OA;
use Symfony\Component\Serializer\Attribute\Context;
use Symfony\Component\Serializer\Normalizer\AbstractObjectNormalizer;

/**
 * Where my account stands with an organization (ADR 0103). The summary that holds it leaves out its own null values,
 * so its fields keep theirs.
 */
final readonly class FollowUpResource
{
    private const array KEEPS_ITS_NULL = [AbstractObjectNormalizer::SKIP_NULL_VALUES => false];

    public function __construct(
        #[Context(self::KEEPS_ITS_NULL)]
        #[OA\Property(description: 'The latest exchange marked done or missed. A past exchange that nobody marked counts as neither the last nor the next')]
        public ?FollowUpExchangeResource $lastExchange,
        #[Context(self::KEEPS_ITS_NULL)]
        #[OA\Property(description: 'The first planned exchange still to come')]
        public ?FollowUpExchangeResource $nextExchange,
        #[OA\Property(description: 'How many open to-dos the organization and its contacts have')]
        public int $openToDos,
        #[Context(self::KEEPS_ITS_NULL)]
        #[OA\Property(description: 'The day the earliest open to-do is due, overdue included, `Y-m-d`', format: 'date')]
        public ?string $nextToDoDueOn,
        #[OA\Property(enum: OrganizationResource::PROSPECTING_STATUSES, description: OrganizationResource::PROSPECTING_STATUS_DESCRIPTION)]
        public string $prospectingStatus,
        #[OA\Property(enum: OrganizationResource::TEMPERATURES, description: OrganizationResource::TEMPERATURE_DESCRIPTION)]
        public string $temperature,
    ) {
    }
}
