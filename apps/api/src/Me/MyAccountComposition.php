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

/**
 * Composes my account (ADR 0217). Accounts reads my membership and my organization, with what it offers me on them.
 * PersonalData reads my profile under the person id Accounts gives, with what it offers me on it. What I sign in with
 * is read separately (`/api/me/sign-in`). My roles decide the creations it offers me (ADR 0250), and the sections it
 * leads me to (ADR 0251). A command returns nothing, so a controller reads my account
 * again after it to answer with the fresh resource.
 */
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
            links: new AccountLinksResource(
                self: $this->links->to('api_me_show'),
                changeMyName: $profile->links->changeMyName,
                changeMyContactDetails: $profile->links->changeMyContactDetails,
                changeMyPicture: $profile->links->changeMyPicture,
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
