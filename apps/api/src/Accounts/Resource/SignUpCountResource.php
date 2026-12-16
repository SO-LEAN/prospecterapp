<?php

declare(strict_types=1);

namespace App\Accounts\Resource;

use Symfony\Component\Serializer\Attribute\SerializedName;

/**
 * How many sign-ups await the super administrator's decision: confirmed, and neither frozen nor decided.
 */
final readonly class SignUpCountResource
{
    public function __construct(
        public int $count,
        #[SerializedName('_links')]
        public SignUpCountLinksResource $links,
    ) {
    }
}
