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

final readonly class AccountResource
{
    public function __construct(
        public PersonNameResource $name,
        public PersonContactDetailsResource $contactDetails,
        public ?ImageResource $picture,
        public AccountOrganizationResource $organization,
        #[OA\Property(description: 'Whether every member of my account signs in with a second factor. A member without one may only add it')]
        public bool $twoFactorRequired,
        #[OA\Property(description: 'The code of the language I chose, fr or en. Null until I choose one: the client then follows the browser\'s language', enum: ['fr', 'en'], example: 'en')]
        public ?string $language,
        #[SerializedName('_links')]
        #[Context([AbstractObjectNormalizer::SKIP_NULL_VALUES => true])]
        public AccountLinksResource $links,
    ) {
    }
}
