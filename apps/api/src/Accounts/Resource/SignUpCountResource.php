<?php

declare(strict_types=1);

namespace App\Accounts\Resource;

use Symfony\Component\Serializer\Attribute\SerializedName;

final readonly class SignUpCountResource
{
    public function __construct(
        public int $count,
        #[SerializedName('_links')]
        public SignUpCountLinksResource $links,
    ) {
    }
}
