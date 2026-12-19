<?php

declare(strict_types=1);

namespace App\SignIn\Resource;

use Symfony\Component\Serializer\Attribute\SerializedName;

/**
 * The member who signs in with a login email, whose place the super administrator may take (ADR 0262).
 */
final readonly class FoundMemberResource
{
    public function __construct(
        public string $id,
        #[SerializedName('_links')]
        public FoundMemberLinksResource $links,
    ) {
    }
}
