<?php

declare(strict_types=1);

namespace App\SignIn\Resource;

use Symfony\Component\Serializer\Attribute\SerializedName;

final readonly class FoundMemberResource
{
    public function __construct(
        public string $id,
        #[SerializedName('_links')]
        public FoundMemberLinksResource $links,
    ) {
    }
}
