<?php

declare(strict_types=1);

namespace App\Me\Resource;

use Symfony\Component\Serializer\Attribute\Context;
use Symfony\Component\Serializer\Attribute\SerializedName;
use Symfony\Component\Serializer\Normalizer\AbstractObjectNormalizer;

/**
 * My team: the members of my account, in the order they were registered.
 */
final readonly class TeamResource
{
    /**
     * @param list<TeammateResource> $members
     */
    public function __construct(
        public array $members,
        #[SerializedName('_links')]
        #[Context([AbstractObjectNormalizer::SKIP_NULL_VALUES => true])]
        public TeamLinksResource $links,
    ) {
    }
}
