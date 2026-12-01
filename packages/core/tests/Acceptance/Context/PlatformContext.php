<?php

declare(strict_types=1);

namespace Tests\Core\Acceptance\Context;

use Behat\Behat\Context\Context;
use Behat\Gherkin\Node\TableNode;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Prospecter\Core\Accounts\Application\Platforms\ChangeMyPlatforms\ChangeMyPlatforms;
use Prospecter\Core\Accounts\Application\Platforms\MyPlatform;
use Prospecter\Core\Accounts\Application\Platforms\MyPlatforms;
use Prospecter\Core\Accounts\Domain\Model\Role;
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

    /**
     * Does what the screen does: it saves my whole list, in my order, at each change.
     */
    #[When('/^j\'enregistre mes plateformes (?<addresses>"[^"]*"(?:, "[^"]*")*)$/')]
    public function iSaveMyPlatforms(string $addresses): void
    {
        $this->application->dispatch(new ChangeMyPlatforms($this->application->signedIn(), self::quoted($addresses), $this->application->now()));
    }

    #[When('je retire toutes mes plateformes')]
    public function iRemoveAllMyPlatforms(): void
    {
        $this->application->dispatch(new ChangeMyPlatforms($this->application->signedIn(), [], $this->application->now()));
    }

    #[Given('/^un autre membre de "(?<account>[^"]*)" a enregistré ses plateformes (?<addresses>"[^"]*"(?:, "[^"]*")*)$/')]
    public function anotherMemberSavedTheirPlatforms(string $account, string $addresses): void
    {
        $colleague = $this->scenario->aMemberOf('un autre membre', $account, Role::User, Role::Prospector);
        $this->application->dispatch(new ChangeMyPlatforms($colleague->id()->value, self::quoted($addresses), $this->application->now()));
    }

    /**
     * @return list<string>
     */
    private static function quoted(string $addresses): array
    {
        preg_match_all('/"([^"]*)"/', $addresses, $quoted);

        return $quoted[1];
    }

    #[Then('mes plateformes sont :')]
    public function myPlatformsAre(TableNode $platforms): void
    {
        Expect::same(array_map(static fn (array $row): array => [$row['adresse'], $row['nom']], $platforms->getColumnsHash()), $this->myPlatforms());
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
