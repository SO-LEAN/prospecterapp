<?php

declare(strict_types=1);

namespace App\Accounts\Resource;

use Symfony\Component\Serializer\Attribute\Context;
use Symfony\Component\Serializer\Attribute\SerializedName;
use Symfony\Component\Serializer\Normalizer\AbstractObjectNormalizer;

/**
 * A slice of the accounts, the newest first. The link next leads to the next slice.
 */
final readonly class AccountListResource
{
    /**
     * @param list<ListedAccountResource> $items
     */
    public function __construct(
        public array $items,
        #[SerializedName('_links')]
        #[Context([AbstractObjectNormalizer::SKIP_NULL_VALUES => true])]
        public AccountListLinksResource $links,
    ) {
    }
}
