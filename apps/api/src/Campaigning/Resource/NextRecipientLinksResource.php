<?php

declare(strict_types=1);

namespace App\Campaigning\Resource;

use App\Shared\Resource\LinkResource;
use App\Shared\Resource\Offers;

final readonly class NextRecipientLinksResource
{
    public function __construct(
        #[Offers('api_campaigns_note_exchange')]
        public LinkResource $noteExchange,
        #[Offers('api_campaigns_dismiss_recipient')]
        public LinkResource $dismiss,
    ) {
    }
}
