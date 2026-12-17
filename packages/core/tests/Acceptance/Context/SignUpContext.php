<?php

declare(strict_types=1);

namespace Tests\Core\Acceptance\Context;

use Behat\Behat\Context\Context;
use Behat\Gherkin\Node\TableNode;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Prospecter\Core\Accounts\Application\SignUp\AcceptASignUp\AcceptASignUp;
use Prospecter\Core\Accounts\Application\SignUp\AttachASignUp\AttachASignUp;
use Prospecter\Core\Accounts\Application\SignUp\ConfirmMySignUp\ConfirmMySignUp;
use Prospecter\Core\Accounts\Application\SignUp\FreezeASignUp\FreezeASignUp;
use Prospecter\Core\Accounts\Application\SignUp\ListedSignUp;
use Prospecter\Core\Accounts\Application\SignUp\RefuseASignUp\RefuseASignUp;
use Prospecter\Core\Accounts\Application\SignUp\SignUpAgain\SignUpAgain;
use Prospecter\Core\Accounts\Application\SignUp\SignUpMyOrganization\SignUpMyOrganization;
use Prospecter\Core\Accounts\Application\SignUp\SignUpPage;
use Prospecter\Core\Accounts\Contract\Service\ListAccounts\ListAccounts;
use Prospecter\Core\Accounts\Domain\Event\SignUpEvent;
use Prospecter\Core\Accounts\Domain\Model\SignUpList;
use Prospecter\Core\Accounts\Domain\Model\SignUpStatus;
use Prospecter\Core\SharedKernel\Domain\Contact\Email;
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
    private const int EVERY_SIGN_UP = 100;

    private ?SignUpPage $page = null;
    private int $max = self::EVERY_SIGN_UP;

    private ?int $count = null;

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
        $this->thePersonSignsInWith($id, $values['e-mail de connexion']);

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

    #[When('le super administrateur rattache l\'inscription de :name au compte de :account :')]
    public function theSuperAdministratorAttaches(string $name, string $account, TableNode $table): void
    {
        $this->theSuperAdministratorAttachesToTheAccount($name, $this->scenario->idOf($account), $table);
    }

    #[When('le super administrateur rattache l\'inscription de :name au compte :id :')]
    public function theSuperAdministratorAttachesToTheAccount(string $name, string $id, TableNode $table): void
    {
        $values = Vocabulary::values(Vocabulary::rows($table));
        $this->application->dispatch(new AttachASignUp(
            id: $this->signUpOf($name),
            accountId: $id,
            profileId: $this->application->newIdentity(),
            roles: Vocabulary::roles($values['rôles']),
            executedAt: $this->application->now(),
        ));
    }

    #[When('le super administrateur refuse l\'inscription de :name')]
    public function theSuperAdministratorRefuses(string $name): void
    {
        $this->application->dispatch(new RefuseASignUp($this->signUpOf($name), $this->application->now()));
    }

    #[When('le super administrateur refuse l\'inscription :id')]
    public function theSuperAdministratorRefusesTheSignUp(string $id): void
    {
        $this->application->dispatch(new RefuseASignUp($id, $this->application->now()));
    }

    #[When('le super administrateur gèle l\'inscription :id')]
    public function theSuperAdministratorFreezesTheSignUp(string $id): void
    {
        $this->application->dispatch(new FreezeASignUp($id, $this->application->now()));
    }

    #[When('le super administrateur gèle l\'inscription de :name')]
    public function theSuperAdministratorFreezes(string $name): void
    {
        $this->application->dispatch(new FreezeASignUp($this->signUpOf($name), $this->application->now()));
    }

    #[When('la personne qui a inscrit :name s\'inscrit de nouveau :')]
    public function thePersonWhoSignedUpSignsUpAgain(string $name, TableNode $table): void
    {
        $values = Vocabulary::values(Vocabulary::rows($table));
        $this->mySignUp = $this->signUpOf($name);
        $this->application->dispatch(new SignUpAgain($this->mySignUp, $values['raison sociale'], $values['forme juridique'], $this->application->now()));
    }

    #[When('elle confirme de nouveau son inscription')]
    public function sheConfirmsHerSignUpAgain(): void
    {
        $this->iConfirmMySignUp();
    }

    #[Then('le super administrateur ne voit aucune inscription à valider')]
    public function theSuperAdministratorSeesNoSignUpToValidate(): void
    {
        $this->theSuperAdministratorListsTheSignUpsToValidate();
        Expect::same([], Expect::present($this->page, 'The sign-ups were expected')->signUps);
    }

    #[Then('parmi les inscriptions refusées, il voit :')]
    public function amongTheRefusedSignUpsHeSees(TableNode $table): void
    {
        $this->page = $this->application->listTheSignUps(SignUpList::Refused->value, null, self::EVERY_SIGN_UP);
        $this->heSeesTheSignUps($table);
    }

    #[When('le super administrateur liste les inscriptions à valider')]
    public function theSuperAdministratorListsTheSignUpsToValidate(): void
    {
        $this->page = $this->application->listTheSignUps(SignUpList::ToValidate->value, null, self::EVERY_SIGN_UP);
    }

    #[When('le super administrateur liste les inscriptions à valider, :max à la fois')]
    public function theSuperAdministratorListsTheSignUpsToValidateBySlices(int $max): void
    {
        $this->max = $max;
        $this->page = $this->application->listTheSignUps(SignUpList::ToValidate->value, null, $max);
    }

    #[When('le super administrateur compte les inscriptions en attente')]
    public function theSuperAdministratorCountsTheSignUpsAwaitingValidation(): void
    {
        $this->count = $this->application->countTheSignUpsAwaitingValidation();
    }

    #[Then('il en compte :count')]
    public function heCounts(int $count): void
    {
        Expect::same($count, Expect::present($this->count, sprintf('A count was expected, got: %s', $this->application->refusal()?->getMessage())));
    }

    #[When('le super administrateur voit l\'inscription de :name')]
    public function theSuperAdministratorViewsTheSignUpOf(string $name): void
    {
        $this->theSuperAdministratorViewsTheSignUp($this->signUpOf($name));
    }

    #[When('le super administrateur voit l\'inscription :id')]
    public function theSuperAdministratorViewsTheSignUp(string $id): void
    {
        $signUp = $this->application->viewASignUp($id);
        $this->page = null === $signUp ? null : new SignUpPage([$signUp], null);
    }

    #[When('il liste les suivantes')]
    public function heListsTheNextOnes(): void
    {
        $next = Expect::present($this->page?->next, 'A next slice was expected');
        $this->page = $this->application->listTheSignUps(SignUpList::ToValidate->value, $next, $this->max);
    }

    #[Then('il voit les inscriptions :names, puis d\'autres')]
    public function heSeesTheSignUpsThenOthers(string $names): void
    {
        $this->expectTheSignUpsNamed($names);
        Expect::that(null !== $this->page?->next, 'Other sign-ups were expected after these');
    }

    #[Then('il voit les inscriptions :names, et aucune autre')]
    public function heSeesTheSignUpsAndNoOther(string $names): void
    {
        $this->expectTheSignUpsNamed($names);
        Expect::that(null === $this->page?->next, 'No other sign-up was expected');
    }

    #[Then('il voit les inscriptions :')]
    public function heSeesTheSignUps(TableNode $table): void
    {
        $page = Expect::present($this->page, sprintf('The sign-ups were expected, got: %s', $this->application->refusal()?->getMessage()));

        Expect::same($table->getHash(), array_map(static fn (ListedSignUp $signUp): array => [
            'raison sociale' => (string) $signUp->organizationCorporateName,
            'forme juridique' => (string) $signUp->organizationForm,
            'statut' => $signUp->status,
            'tentatives' => (string) $signUp->attempts,
            'il peut' => implode(', ', Vocabulary::describeIntents($signUp->possibleIntents)),
        ], $page->signUps));
    }

    /**
     * Authentication keeps the email the person signed up with, under their sign-up's id, as the API does.
     */
    private function thePersonSignsInWith(string $signUp, ?string $loginEmail): void
    {
        if (null !== $loginEmail) {
            $this->application->loginEmails->signsInWith(new MemberId($signUp), new Email($loginEmail));
        }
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

    #[Then('l\'inscription de :name a publié « :event », sans membre')]
    public function theSignUpPublished(string $name, string $event): void
    {
        $published = array_values(array_filter($this->application->events->published(SignUpEvent::class), static fn (SignUpEvent $published): bool => new \ReflectionClass($published)->getShortName() === $event));

        Expect::same([[$this->signUpOf($name), null]], array_map(static fn (SignUpEvent $published): array => [$published->signUpId->value, $published->by], $published));
    }

    private function expectTheSignUpsNamed(string $names): void
    {
        $page = Expect::present($this->page, sprintf('The sign-ups were expected, got: %s', $this->application->refusal()?->getMessage()));
        Expect::same(explode(', ', $names), array_map(static fn (ListedSignUp $signUp): ?string => $signUp->organizationCorporateName, $page->signUps));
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
