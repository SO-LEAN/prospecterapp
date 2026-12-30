<?php

declare(strict_types=1);

namespace Tests\Core\Acceptance\Context;

use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Prospecter\Core\Accounts\Application\Member\ChangeMyLanguage\ChangeMyLanguage;
use Prospecter\Core\Accounts\Domain\Model\Role;
use Tests\Core\Acceptance\Expect;

/**
 * The language a member uses Prospecter in, which their account shows.
 */
final class LanguageContext implements Context
{
    use SharesTheScenario;

    #[When('je choisis la langue :code')]
    public function iChooseTheLanguage(string $code): void
    {
        $this->application->dispatch(new ChangeMyLanguage($this->application->signedIn(), $code, $this->application->now()));
    }

    #[Given('un autre membre de :account a choisi la langue :code')]
    public function anotherMemberChoseTheLanguage(string $account, string $code): void
    {
        $colleague = $this->scenario->aMemberOf('un autre membre', $account, Role::User, Role::Prospector);
        $this->application->dispatch(new ChangeMyLanguage($colleague->id()->value, $code, $this->application->now()));
    }

    #[Then('ma langue est :code')]
    public function myLanguageIs(string $code): void
    {
        Expect::same($code, $this->myLanguage());
    }

    #[Then('je n\'ai choisi aucune langue')]
    public function iChoseNoLanguage(): void
    {
        Expect::same(null, $this->myLanguage());
    }

    private function myLanguage(): ?string
    {
        $account = Expect::present($this->application->viewMyAccount(), sprintf('My account was expected, got: %s', $this->application->refusal()?->getMessage()));

        return $account->language;
    }
}
