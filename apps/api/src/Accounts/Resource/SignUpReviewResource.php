<?php

declare(strict_types=1);

namespace App\Accounts\Resource;

use OpenApi\Attributes as OA;
use Symfony\Component\Serializer\Attribute\Context;
use Symfony\Component\Serializer\Attribute\SerializedName;
use Symfony\Component\Serializer\Normalizer\AbstractObjectNormalizer;

/**
 * A sign-up as the super administrator reviews it (ADR 0262): the organization, the email Cognito keeps, where it
 * stands, and what they may decide.
 */
final readonly class SignUpReviewResource
{
    public function __construct(
        #[OA\Property(format: 'uuid')]
        public string $id,
        public SignedUpOrganizationResource $organization,
        #[OA\Property(description: 'The email the person signed up with, null when the user pool no longer knows them', format: 'email')]
        public ?string $email,
        #[OA\Property(enum: ['awaitingConfirmation', 'awaitingValidation', 'frozen', 'refused', 'accepted'])]
        public string $status,
        #[OA\Property(description: 'How many times the person signed up, the first one included')]
        public int $attempts,
        #[OA\Property(format: 'date-time')]
        public string $signedUpAt,
        #[OA\Property(format: 'date-time')]
        public string $modifiedAt,
        #[SerializedName('_links')]
        #[Context([AbstractObjectNormalizer::SKIP_NULL_VALUES => true])]
        public SignUpReviewLinksResource $links,
    ) {
    }
}
