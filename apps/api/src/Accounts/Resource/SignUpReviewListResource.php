<?php

declare(strict_types=1);

namespace App\Accounts\Resource;

use Symfony\Component\Serializer\Attribute\Context;
use Symfony\Component\Serializer\Attribute\SerializedName;
use Symfony\Component\Serializer\Normalizer\AbstractObjectNormalizer;

/**
 * A slice of one list of sign-ups, the oldest first. The link next leads to the next slice.
 */
final readonly class SignUpReviewListResource
{
    /**
     * @param list<SignUpReviewResource> $items
     */
    public function __construct(
        public array $items,
        #[SerializedName('_links')]
        #[Context([AbstractObjectNormalizer::SKIP_NULL_VALUES => true])]
        public SignUpReviewListLinksResource $links,
    ) {
    }
}
