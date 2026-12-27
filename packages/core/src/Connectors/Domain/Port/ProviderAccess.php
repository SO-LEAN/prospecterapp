<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Domain\Port;

use Prospecter\Core\Connectors\Domain\Exception\AccessNotGranted;
use Prospecter\Core\Connectors\Domain\Model\ClientCredentials;
use Prospecter\Core\Connectors\Domain\Model\Grant;
use Prospecter\Core\Connectors\Domain\Model\Provider;
use Prospecter\Core\Connectors\Domain\Model\RefreshToken;

interface ProviderAccess
{
    /**
     * @throws AccessNotGranted
     */
    public function exchange(ClientCredentials $client, string $code, string $codeVerifier): Grant;

    /**
     * False once the provider refuses the token. The member revoked it, it expired, or it was replaced too many times.
     */
    public function stillGrants(ClientCredentials $client, RefreshToken $refreshToken): bool;

    /**
     * Never fails: an access that the provider could not revoke is forgotten all the same. A token is revoked without
     * its client, because the client may be gone.
     */
    public function revoke(Provider $provider, RefreshToken $refreshToken): void;
}
