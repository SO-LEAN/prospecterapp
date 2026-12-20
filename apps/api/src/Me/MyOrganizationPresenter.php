<?php

declare(strict_types=1);

namespace App\Me;

use App\Me\Resource\MyOrganizationLinksResource;
use App\Shared\Links;
use App\Shared\Resource\LinkResource;
use Prospecter\Core\Accounts\Application\Account\MyAccount;
use Prospecter\Core\Accounts\Application\Account\ViewMyAccount\ViewMyAccountOutput;

/**
 * Presents what Accounts shows of my account: my membership, and a link per intent it offers me on my organization. One
 * presenter serves one call (ADR 0085).
 */
final class MyOrganizationPresenter implements ViewMyAccountOutput
{
    private const array ROUTES = [
        'ReviseLegalIdentity' => ['reviseMyOrganizationIdentity', 'api_me_revise_organization_identity'],
        'ChangeLogo' => ['changeMyOrganizationLogo', 'api_me_change_organization_logo'],
        'RemoveLogo' => ['removeMyOrganizationLogo', 'api_me_remove_organization_logo'],
        'Relocate' => ['relocateMyOrganization', 'api_me_relocate_organization'],
        'RequireTwoFactor' => ['requireTwoFactor', 'api_me_require_two_factor'],
        'StopRequiringTwoFactor' => ['stopRequiringTwoFactor', 'api_me_stop_requiring_two_factor'],
    ];

    public private(set) MyAccount $account;

    public private(set) MyOrganizationLinksResource $links;

    public function __construct(private readonly Links $routes)
    {
    }

    public function present(MyAccount $account): void
    {
        $this->account = $account;
        $this->links = new MyOrganizationLinksResource(...$this->possible($account->accountIntents));
    }

    /**
     * @param list<string> $intents
     *
     * @return array<string, LinkResource> by link name
     */
    private function possible(array $intents): array
    {
        $possible = [];

        foreach ($intents as $intent) {
            if (isset(self::ROUTES[$intent])) {
                [$name, $route] = self::ROUTES[$intent];
                $possible[$name] = $this->routes->to($route);
            }
        }

        return $possible;
    }
}
