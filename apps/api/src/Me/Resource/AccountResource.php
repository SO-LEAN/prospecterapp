<?php

declare(strict_types=1);

namespace App\Me\Resource;

use App\PersonalData\Resource\PersonContactDetailsResource;
use App\PersonalData\Resource\PersonNameResource;
use App\Shared\Resource\ImageResource;
use OpenApi\Attributes as OA;
use Symfony\Component\Serializer\Attribute\Context;
use Symfony\Component\Serializer\Attribute\SerializedName;
use Symfony\Component\Serializer\Normalizer\AbstractObjectNormalizer;

/**
 * Each part has its own intent to change it: PATCH name, contact-details, organization/legal-identity.
 */
final readonly class AccountResource
{
    public function __construct(
        public PersonNameResource $name,
        public PersonContactDetailsResource $contactDetails,
        public ?ImageResource $picture,
        public AccountOrganizationResource $organization,
        #[OA\Property(description: 'Whether every member of my account signs in with a second factor. A member without one may only add it')]
        public bool $twoFactorRequired,
        #[SerializedName('_links')]
        #[Context([AbstractObjectNormalizer::SKIP_NULL_VALUES => true])]
        public AccountLinksResource $links,
    ) {
    }
}
