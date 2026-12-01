<?php

declare(strict_types=1);

namespace Tests\Core\Acceptance\Context;

use Behat\Behat\Context\Context;
use Behat\Step\Then;
use Behat\Step\When;
use Prospecter\Core\Accounts\Application\Platforms\MyPlatform;
use Prospecter\Core\Accounts\Application\Platforms\MyPlatforms;
use Tests\Core\Acceptance\Expect;

/**
 * A member's prospecting platforms, which they open from the application.
 */
final class PlatformContext implements Context
{
    use SharesTheScenario;

    private ?MyPlatforms $platforms = null;

    #[When('je consulte mes plateformes')]
    public function iViewMyPlatforms(): void
    {
        $this->platforms = $this->application->consultMyPlatforms();
    }

    #[Then('je n\'ai aucune plateforme')]
    public function iHaveNoPlatform(): void
    {
        Expect::same([], $this->myPlatforms());
    }

    /**
     * @return list<array{string, string}> each platform's address and name, in my order
     */
    private function myPlatforms(): array
    {
        $this->iViewMyPlatforms();
        $platforms = Expect::present($this->platforms, sprintf('My platforms were expected, got: %s', $this->application->refusal()?->getMessage()));

        return array_map(static fn (MyPlatform $platform): array => [$platform->address, $platform->host], $platforms->platforms);
    }
}
