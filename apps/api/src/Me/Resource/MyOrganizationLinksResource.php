<?php

declare(strict_types=1);

namespace App\Me\Resource;

use App\Shared\Resource\LinkResource;
use App\Shared\Resource\Offers;

final readonly class MyOrganizationLinksResource
{
    public function __construct(
        #[Offers('api_me_revise_organization_identity')]
        public ?LinkResource $reviseMyOrganizationIdentity = null,
        #[Offers('api_me_change_organization_logo')]
        public ?LinkResource $changeMyOrganizationLogo = null,
        #[Offers('api_me_remove_organization_logo')]
        public ?LinkResource $removeMyOrganizationLogo = null,
        #[Offers('api_me_relocate_organization')]
        public ?LinkResource $relocateMyOrganization = null,
        #[Offers('api_me_require_two_factor')]
        public ?LinkResource $requireTwoFactor = null,
        #[Offers('api_me_stop_requiring_two_factor')]
        public ?LinkResource $stopRequiringTwoFactor = null,
    ) {
    }
}
