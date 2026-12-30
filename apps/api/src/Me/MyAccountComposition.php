<?php

declare(strict_types=1);

namespace App\Me;

use App\Me\Resource\AccountLinksResource;
use App\Me\Resource\AccountOrganizationResource;
use App\Me\Resource\AccountResource;
use App\PersonalData\Resource\PersonContactDetailsResource;
use App\PersonalData\Resource\PersonNameResource;
use App\Shared\ImageResourceFactory;
use App\Shared\Links;
use App\Shared\Resource\AddressResource;
use App\Shared\Resource\LegalIdentityResource;
use App\Shared\Resource\LocationResource;
use Prospecter\Core\Accounts\Application\Account\MyAccount;
use Prospecter\Core\Accounts\Application\Account\ViewMyAccount\ViewMyAccount;
use Prospecter\Core\PersonalData\Application\Person\ViewPerson\ViewPerson;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Symfony\Component\DependencyInjection\Attribute\Target;

final readonly class MyAccountComposition
{
    public function __construct(
        #[Target]
        private QueryHandler $viewMyAccount,
        #[Target]
        private QueryHandler $viewPerson,
        private ImageResourceFactory $images,
        private Links $links,
        private MyCreations $myCreations,
        private MySections $mySections,
    ) {
    }

    public function read(string $me): AccountResource
    {
        $organization = new MyOrganizationPresenter($this->links);
        $this->viewMyAccount->__invoke(new ViewMyAccount($me), $organization);
        $profile = new MyProfilePresenter($this->links);
        $this->viewPerson->__invoke(new ViewPerson($me, $organization->account->personId), $profile);
        $card = $profile->me;
        $creations = $this->myCreations->links();
        $sections = $this->mySections->links();

        return new AccountResource(
            name: new PersonNameResource($card->firstName, $card->lastName),
            contactDetails: PersonContactDetailsResource::of($card),
            picture: $this->images->create($card->picture?->url),
            organization: $this->organizationOf($organization->account),
            twoFactorRequired: $organization->account->twoFactorRequired,
            language: $organization->account->language,
            links: new AccountLinksResource(
                self: $this->links->to('api_me_show'),
                changeMyName: $profile->links->changeMyName,
                changeMyContactDetails: $profile->links->changeMyContactDetails,
                changeMyPicture: $profile->links->changeMyPicture,
                changeMyLanguage: $this->links->to('api_me_change_language'),
                reviseMyOrganizationIdentity: $organization->links->reviseMyOrganizationIdentity,
                changeMyOrganizationLogo: $organization->links->changeMyOrganizationLogo,
                removeMyOrganizationLogo: $organization->links->removeMyOrganizationLogo,
                relocateMyOrganization: $organization->links->relocateMyOrganization,
                requireTwoFactor: $organization->links->requireTwoFactor,
                stopRequiringTwoFactor: $organization->links->stopRequiringTwoFactor,
                dashboard: $sections->dashboard,
                organizations: $sections->organizations,
                contacts: $sections->contacts,
                calendar: $sections->calendar,
                campaigns: $sections->campaigns,
                toDos: $sections->toDos,
                pipeline: $sections->pipeline,
                signUps: $sections->signUps,
                members: $sections->members,
                synchronizeSchoolHolidays: $sections->synchronizeSchoolHolidays,
                startProspecting: $creations->startProspecting,
                collect: $creations->collect,
                prepare: $creations->prepare,
            ),
        );
    }

    private function organizationOf(MyAccount $account): AccountOrganizationResource
    {
        return new AccountOrganizationResource(
            new LegalIdentityResource($account->organizationCorporateName, $account->organizationForm, $account->organizationType, null),
            $this->images->create($account->organizationLogo?->url),
            AddressResource::orNone($account->organizationStreet, $account->organizationPostalCode, $account->organizationCity, $account->organizationCountry),
            LocationResource::orNone($account->organizationLatitude, $account->organizationLongitude),
        );
    }
}
