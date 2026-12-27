<?php

declare(strict_types=1);

namespace App\SignIn;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;

/**
 * A no is never kept, so that a member who just turned the app on is let in at once. Another instance may still read a
 * turned-off app as on until its yes expires (ADR 0260).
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
