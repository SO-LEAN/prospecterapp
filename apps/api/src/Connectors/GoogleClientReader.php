<?php

declare(strict_types=1);

namespace App\Connectors;

use App\Connectors\Google\GoogleEndpoints;
use App\Connectors\Resource\GoogleClientResource;
use App\Security\User;
use App\Shared\Links;
use Prospecter\Core\Connectors\Application\Client\ViewMyAccountClients\ViewMyAccountClients;
use Prospecter\Core\SharedKernel\Application\Handler\QueryHandler;
use Symfony\Component\DependencyInjection\Attribute\Target;

final readonly class GoogleClientReader
{
    public function __construct(
        #[Target]
        private QueryHandler $viewMyAccountClients,
        private Links $links,
        private GoogleEndpoints $googleEndpoints,
        private GmailNotificationEndpoint $gmailNotificationEndpoint,
    ) {
    }

    public function read(User $me): GoogleClientResource
    {
        $presenter = new GoogleClientResourcePresenter($this->links, $this->googleEndpoints->redirectUri, $this->gmailNotificationEndpoint->of($me->accountId()));
        $this->viewMyAccountClients->__invoke(new ViewMyAccountClients($me->memberId()), $presenter);

        return $presenter->resource;
    }
}
