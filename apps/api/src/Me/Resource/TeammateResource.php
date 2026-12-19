<?php

declare(strict_types=1);

namespace App\Me\Resource;

use App\PersonalData\Resource\PersonNameResource;
use App\Shared\Resource\ImageResource;
use OpenApi\Attributes as OA;
use Symfony\Component\Serializer\Attribute\Context;
use Symfony\Component\Serializer\Attribute\SerializedName;
use Symfony\Component\Serializer\Normalizer\AbstractObjectNormalizer;

/**
 * A member of my account, named by their profile as I may read it.
 */
final readonly class TeammateResource
{
    /**
     * @param list<string> $roles
     */
    public function __construct(
        #[OA\Property(description: 'Their member id, which names them in my team\'s paths')]
        public string $id,
        #[OA\Property(description: 'Whether they are me')]
        public bool $me,
        public PersonNameResource $name,
        #[OA\Property(description: 'Their profile\'s email. Every member of the account reads it unmasked (ADR 0129, amended).')]
        public ?string $email,
        public ?ImageResource $picture,
        #[OA\Property(description: 'What they work with, besides signing in', items: new OA\Items(type: 'string', enum: ['prospector', 'personalData', 'administrator']))]
        public array $roles,
        #[SerializedName('_links')]
        #[Context([AbstractObjectNormalizer::SKIP_NULL_VALUES => true, AbstractObjectNormalizer::PRESERVE_EMPTY_OBJECTS => true])]
        public TeammateLinksResource $links,
    ) {
    }
}
