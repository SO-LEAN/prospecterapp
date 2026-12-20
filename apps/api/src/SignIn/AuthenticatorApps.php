<?php

declare(strict_types=1);

namespace App\SignIn;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;

/**
 * Whether a member signs in with an authenticator app, as Cognito says (ADR 0260). A yes is kept a few minutes, so that
 * a member whose account requires the app costs no call to Cognito on each request. A no is never kept: the member
 * turns the app on on the user pool, and the API learns it at their next request. Turned off through the API, the app
 * is off at once on this instance. Another instance, or the user pool itself, may still read it as on for those few
 * minutes.
 */
final readonly class AuthenticatorApps
{
    private const int KEPT_SECONDS = 300;

    public function __construct(
        private Credentials $credentials,
        #[Autowire(service: 'app.authenticator_apps.cache')]
        private CacheInterface $kept,
    ) {
    }

    public function isOn(string $memberId): bool
    {
        return $this->kept->get(self::keyOf($memberId), function (ItemInterface $item, bool &$save) use ($memberId): bool {
            $item->expiresAfter(self::KEPT_SECONDS);
            $isOn = $this->credentials->authenticatorAppIsOn($memberId);
            $save = $isOn;

            return $isOn;
        });
    }

    public function turnOff(string $memberId): void
    {
        $this->credentials->turnAuthenticatorAppOff($memberId);
        $this->kept->delete(self::keyOf($memberId));
    }

    private static function keyOf(string $memberId): string
    {
        return sprintf('authenticator_app.%s', $memberId);
    }
}
