<?php

declare(strict_types=1);

namespace Tests\Core\Acceptance\Context;

use Behat\Behat\Context\Context;
use Behat\Gherkin\Node\TableNode;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Prospecter\Core\Accounts\Application\SignUp\AcceptASignUp\AcceptASignUp;
use Prospecter\Core\Accounts\Application\SignUp\ConfirmMySignUp\ConfirmMySignUp;
use Prospecter\Core\Accounts\Application\SignUp\SignUpMyOrganization\SignUpMyOrganization;
use Prospecter\Core\Accounts\Contract\Service\ListAccounts\ListAccounts;
use Prospecter\Core\Accounts\Domain\Event\SignUpEvent;
use Prospecter\Core\Accounts\Domain\Model\SignUpStatus;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Tests\Core\Acceptance\Expect;
use Tests\Core\Acceptance\Vocabulary;

/**
 * A person who signs their organization up alone, before any account is open for them.
 */
final class SignUpContext implements Context
{
    use SharesTheScenario;

    private const int EVERY_ACCOUNT = 100;

    private ?string $mySignUp = null;
    private ?string $accountToOpen = null;

    /** @var array<string, string> the sign-ups' ids, by their organization's corporate name */
    private array $signUps = [];

    #[Given('j\'ai inscrit mon organisation :')]
    #[When('j\'inscris mon organisation :')]
    public function iSignUpMyOrganization(TableNode $table): void
    {
        $values = Vocabulary::values(Vocabulary::rows($table));
        $this->mySignUp = $this->application->newIdentity();
        $this->accountToOpen = $this->application->newIdentity();
        $this->application->dispatch(new SignUpMyOrganization($this->mySignUp, $this->accountToOpen, $values['raison sociale'], $values['forme juridique'], $this->application->now()));
    }

    #[Given('l\'inscription confirmée de :')]
    public function theConfirmedSignUpOf(TableNode $table): void
    {
        $id = $this->theUnconfirmedSignUpOf($table);
        $this->application->dispatch(new ConfirmMySignUp($id, $this->application->now()));
    }

    #[Given('l\'inscription non confirmée de :')]
    public function theUnconfirmedSignUpOf(TableNode $table): string
    {
        $values = Vocabulary::values(Vocabulary::rows($table));
        $name = Expect::present($values['raison sociale'], 'A sign-up has its corporate name');
        $id = $this->application->newIdentity();
        $this->application->dispatch(new SignUpMyOrganization($id, $this->application->newIdentity(), $name, $values['forme juridique'], $this->application->now()));
        $this->signUps[$name] = $id;

        return $id;
    }

    #[When('le super administrateur accepte l\'inscription de :name')]
    public function theSuperAdministratorAccepts(string $name): void
    {
        $this->application->dispatch(new AcceptASignUp($this->signUpOf($name), $this->application->newIdentity(), $this->application->now()));
    }

    #[When('le super administrateur accepte l\'inscription :id')]
    public function theSuperAdministratorAcceptsTheSignUp(string $id): void
    {
        $this->application->dispatch(new AcceptASignUp($id, $this->application->newIdentity(), $this->application->now()));
    }

    #[When('je me connecte en personne qui a inscrit :name')]
    public function iSignInAsThePersonWhoSignedUp(string $name): void
    {
        $this->application->signIn(new MemberId($this->signUpOf($name)));
    }

    #[When('je confirme mon inscription')]
    public function iConfirmMySignUp(): void
    {
        $this->application->dispatch(new ConfirmMySignUp(Expect::present($this->mySignUp, 'I signed nothing up'), $this->application->now()));
    }

    #[When('je confirme l\'inscription :id')]
    public function iConfirmTheSignUp(string $id): void
    {
        $this->application->dispatch(new ConfirmMySignUp($id, $this->application->now()));
    }

    #[Then('mon inscription attend sa validation :')]
    public function mySignUpAwaitsItsValidation(TableNode $table): void
    {
        $this->expectMySignUp(SignUpStatus::AwaitingValidation, $table);
    }

    #[Then('mon inscription attend la confirmation de mon e-mail :')]
    public function mySignUpAwaitsTheConfirmationOfMyEmail(TableNode $table): void
    {
        $this->expectMySignUp(SignUpStatus::AwaitingConfirmation, $table);
    }

    #[Then('aucun compte n\'est ouvert')]
    public function noAccountIsOpen(): void
    {
        Expect::same([], $this->application->listAccounts(new ListAccounts(null, self::EVERY_ACCOUNT))->accountIds);
    }

    #[Then('mon inscription a publié « :event », sans membre, pour le compte qu\'elle ouvrira')]
    public function mySignUpPublished(string $event): void
    {
        $published = array_values(array_filter($this->application->events->published(SignUpEvent::class), static fn (SignUpEvent $published): bool => new \ReflectionClass($published)->getShortName() === $event));

        Expect::same([[$this->mySignUp, $this->accountToOpen, null]], array_map(static fn (SignUpEvent $published): array => [$published->signUpId->value, $published->accountId->value, $published->by], $published));
    }

    private function signUpOf(string $name): string
    {
        return $this->signUps[$name] ?? throw new \LogicException(sprintf('No sign-up of "%s"', $name));
    }

    private function expectMySignUp(SignUpStatus $status, TableNode $table): void
    {
        $values = Vocabulary::values(Vocabulary::rows($table));
        $signUp = Expect::present($this->application->consultMySignUp(Expect::present($this->mySignUp, 'I signed nothing up')), 'My sign-up is unknown');
        Expect::same([$values['raison sociale'], $values['forme juridique'], $status->value], [$signUp->organizationCorporateName, $signUp->organizationForm, $signUp->status]);
    }
}
