<?php

declare(strict_types=1);

namespace Tests\Core\Acceptance\Context;

use Behat\Behat\Context\Context;
use Behat\Gherkin\Node\TableNode;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Prospecter\Core\Accounts\Application\Account\AccountPage;
use Prospecter\Core\Accounts\Application\Account\ChangeMyOrganizationLogo\ChangeMyOrganizationLogo;
use Prospecter\Core\Accounts\Application\Account\ListedAccount;
use Prospecter\Core\Accounts\Application\Account\MyAccount;
use Prospecter\Core\Accounts\Application\Account\OpenAccount\OpenAccount;
use Prospecter\Core\Accounts\Application\Account\RelocateMyOrganization\RelocateMyOrganization;
use Prospecter\Core\Accounts\Application\Account\RemoveMyOrganizationLogo\RemoveMyOrganizationLogo;
use Prospecter\Core\Accounts\Application\Account\RequireTwoFactor\RequireTwoFactor;
use Prospecter\Core\Accounts\Application\Account\ReviseMyOrganizationIdentity\ReviseMyOrganizationIdentity;
use Prospecter\Core\Accounts\Application\Account\StopRequiringTwoFactor\StopRequiringTwoFactor;
use Prospecter\Core\Accounts\Contract\Event\MemberRegistered;
use Prospecter\Core\Accounts\Domain\Model\Account;
use Prospecter\Core\Accounts\Domain\Model\Member;
use Prospecter\Core\Accounts\Domain\Model\Role;
use Prospecter\Core\PersonalData\Application\Person\ChangePersonContactDetails\ChangePersonContactDetails;
use Prospecter\Core\PersonalData\Application\Person\ChangePersonPicture\ChangePersonPicture;
use Prospecter\Core\PersonalData\Application\Person\RenamePerson\RenamePerson;
use Prospecter\Core\PersonalData\Application\Person\ViewPerson\ViewPerson;
use Prospecter\Core\PersonalData\Application\PersonCard;
use Prospecter\Core\SharedKernel\Application\Exception\ErrorType;
use Prospecter\Core\SharedKernel\Domain\Company\LegalIdentity;
use Prospecter\Core\SharedKernel\Domain\Contact\ContactDetails;
use Prospecter\Core\SharedKernel\Domain\Contact\Email;
use Prospecter\Core\SharedKernel\Domain\File\File;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Tests\Core\Acceptance\Expect;
use Tests\Core\Acceptance\Vocabulary;
use Tests\Core\Double\StateOf;

final class AccountContext implements Context
{
    use SharesTheScenario;

    private const int EVERY_ACCOUNT = 100;

    private ?MyAccount $account = null;
    private ?AccountPage $accounts = null;
    private int $max = self::EVERY_ACCOUNT;
    private ?PersonCard $myPerson = null;

    /** @var array<string, Member> by account name */
    private array $administrators = [];

    #[Given('mon profil est :')]
    public function myProfileIs(TableNode $table): void
    {
        $values = Vocabulary::values(Vocabulary::rows($table));
        $me = $this->scenario->myPerson();
        $me->rename(Vocabulary::personName($values), by: $this->scenario->meAsReader(), at: $this->application->now());
        $contactDetails = Vocabulary::contactDetails($values);
        $this->scenario->giveTheProfileItsEmail($this->scenario->meAsReader()->id, $me, $contactDetails->email);
        $me->changeContactDetails($contactDetails, Vocabulary::personReferences($values), by: $this->scenario->meAsReader(), at: $this->application->now());
        $this->application->persons->save($me);
    }

    #[Given('l\'organisation :name a l\'adresse e-mail :email')]
    public function anOrganizationHasTheEmail(string $name, string $email): void
    {
        $this->scenario->openAccount($name, Account::open(new AccountId($this->application->newIdentity()), new LegalIdentity($name), $this->application->now(), new ContactDetails(new Email($email))));
    }

    #[When('j\'ouvre le compte de mon organisation :')]
    public function iOpenTheAccountOfMyOrganization(TableNode $table): void
    {
        $values = Vocabulary::values(Vocabulary::rows($table));
        $founder = $this->application->newIdentity();
        $this->application->dispatch(new OpenAccount($this->application->newIdentity(), $values['raison sociale'], $values['forme juridique'], $founder, $this->application->newIdentity(), $this->application->now()));

        if (null === $this->application->refusal()) {
            $this->application->signIn(new MemberId($founder));
            $this->iViewMyAccount();
        }
    }

    #[When('mon inscription est publiée de nouveau')]
    public function myRegistrationIsPublishedAgain(): void
    {
        $published = $this->application->events->published(MemberRegistered::class);
        $this->application->publishAgain(Expect::present(array_last($published), 'No registration was published'));
    }

    #[When('je consulte mon compte')]
    public function iViewMyAccount(): void
    {
        $this->account = $this->application->viewMyAccount();
        $this->myPerson = null === $this->account ? null : $this->application->viewPerson(new ViewPerson($this->application->signedIn(), $this->scenario->profileOf($this->scenario->me())->value));
    }

    #[When('je change mon nom :')]
    public function iChangeMyName(TableNode $table): void
    {
        $values = Vocabulary::values(Vocabulary::rows($table));
        $this->application->dispatch(new RenamePerson($this->application->signedIn(), $this->scenario->profileOf($this->scenario->me())->value, $values['prénom'], $values['nom'], $this->application->now()));
    }

    #[When('je change mes coordonnées :')]
    public function iChangeMyContactDetails(TableNode $table): void
    {
        $values = Vocabulary::values(Vocabulary::rows($table));
        $this->application->dispatch(new ChangePersonContactDetails($this->application->signedIn(), $this->scenario->profileOf($this->scenario->me())->value, $values['e-mail'], $values['téléphone'], $values['langue'], Vocabulary::links($values), $this->application->now()));
    }

    #[When('je change ma photo avec :fileName')]
    public function iChangeMyPicture(string $fileName): void
    {
        $this->application->dispatch(new ChangePersonPicture($this->application->signedIn(), $this->scenario->profileOf($this->scenario->me())->value, $this->scenario->upload($fileName), $this->application->now()));
    }

    #[When('je révise l\'identité de mon organisation :')]
    public function iReviseMyOrganizationIdentity(TableNode $table): void
    {
        $values = Vocabulary::values(Vocabulary::rows($table));
        $this->application->dispatch(new ReviseMyOrganizationIdentity($this->application->signedIn(), $values['raison sociale'], $values['forme juridique'], $values['type'], $this->application->now()));
    }

    #[When('je change le logo de mon organisation avec :fileName')]
    public function iChangeMyOrganizationLogo(string $fileName): void
    {
        $this->application->dispatch(new ChangeMyOrganizationLogo($this->application->signedIn(), $this->scenario->upload($fileName), $this->application->now()));
    }

    #[Given('le compte :name a le logo :fileName')]
    public function theAccountHasTheLogo(string $name, string $fileName): void
    {
        $account = $this->application->accounts->get($this->scenario->accountIdOf($name));
        $account->changeLogo($this->storedImage($fileName), by: $this->administratorOf($name), at: $this->application->now());
        $this->application->accounts->save($account);
    }

    #[Given('le logo du compte :name a été retiré')]
    public function theAccountLogoWasRemoved(string $name): void
    {
        $account = $this->application->accounts->get($this->scenario->accountIdOf($name));
        $account->removeLogo(by: $this->administratorOf($name), at: $this->application->now());
        $this->application->accounts->save($account);
    }

    #[When('je retire le logo de mon organisation')]
    public function iRemoveMyOrganizationLogo(): void
    {
        $this->application->dispatch(new RemoveMyOrganizationLogo($this->application->signedIn(), $this->application->now()));
    }

    #[When('j\'exige la double authentification pour le compte')]
    public function iRequireTwoFactor(): void
    {
        $this->application->dispatch(new RequireTwoFactor($this->application->signedIn(), $this->application->now()));
    }

    #[When('je n\'exige plus la double authentification pour le compte')]
    public function iNoLongerRequireTwoFactor(): void
    {
        $this->application->dispatch(new StopRequiringTwoFactor($this->application->signedIn(), $this->application->now()));
    }

    #[When('je déménage mon organisation à l\'adresse :')]
    public function iRelocateMyOrganization(TableNode $table): void
    {
        $values = Vocabulary::values(Vocabulary::rows($table));
        $this->application->dispatch(new RelocateMyOrganization($this->application->signedIn(), $values['rue'], $values['code postal'], $values['ville'], $values['pays'], $this->application->now()));
    }

    #[When('j\'efface l\'adresse de mon organisation')]
    public function iEraseTheAddressOfMyOrganization(): void
    {
        $this->application->dispatch(new RelocateMyOrganization($this->application->signedIn(), null, null, null, null, $this->application->now()));
    }

    #[When('le super administrateur liste les comptes')]
    public function theSuperAdministratorListsTheAccounts(): void
    {
        $this->accounts = $this->application->listTheAccounts(null, self::EVERY_ACCOUNT);
    }

    #[When('le super administrateur liste les comptes, :max à la fois')]
    public function theSuperAdministratorListsTheAccountsBySlices(int $max): void
    {
        $this->max = $max;
        $this->accounts = $this->application->listTheAccounts(null, $max);
    }

    #[When('il liste les comptes suivants')]
    public function heListsTheNextAccounts(): void
    {
        $next = Expect::present($this->accounts?->next, 'A next slice was expected');
        $this->accounts = $this->application->listTheAccounts($next, $this->max);
    }

    #[Then('il voit les comptes :names, puis d\'autres')]
    public function heSeesTheAccountsThenOthers(string $names): void
    {
        $this->expectTheAccountsNamed($names);
        Expect::that(null !== $this->accounts?->next, 'Other accounts were expected after these');
    }

    #[Then('il voit les comptes :names, et aucun autre')]
    public function heSeesTheAccountsAndNoOther(string $names): void
    {
        $this->expectTheAccountsNamed($names);
        Expect::that(null === $this->accounts?->next, 'No other account was expected');
    }

    private function expectTheAccountsNamed(string $names): void
    {
        $accounts = Expect::present($this->accounts, sprintf('The accounts were expected, got: %s', $this->application->refusal()?->getMessage()));
        Expect::same(explode(', ', $names), array_map(static fn (ListedAccount $account): ?string => $account->organizationCorporateName, $accounts->accounts));
    }

    #[Then('je vois mon compte :')]
    public function iSeeMyAccount(TableNode $table): void
    {
        $account = Expect::present($this->account, sprintf('My account was expected, got: %s', $this->application->refusal()?->getMessage()));
        $me = Expect::present($this->myPerson, 'My profile was expected');

        Expect::describes(Vocabulary::rows($table), [
            'prénom' => (string) $me->firstName,
            'nom' => (string) $me->lastName,
            'e-mail' => (string) $me->email,
            'raison sociale de mon organisation' => (string) $account->organizationCorporateName,
            'forme juridique de mon organisation' => (string) $account->organizationForm,
            'ville de mon organisation' => (string) $account->organizationCity,
            'position de mon organisation' => Vocabulary::describePosition($account->organizationLongitude, $account->organizationLatitude),
            'mes rôles' => implode(', ', $account->roles),
            'double authentification exigée' => $account->twoFactorRequired ? 'oui' : 'non',
        ]);
    }

    #[Then('je peux sur mon profil :')]
    public function iMayOnMyProfile(TableNode $table): void
    {
        $myPerson = Expect::present($this->myPerson, 'My profile was expected');
        Expect::same($table->getColumn(0), Vocabulary::describeIntents($myPerson->possibleIntents));
    }

    #[Then('je peux sur mon organisation :')]
    public function iMayOnMyOrganization(TableNode $table): void
    {
        $account = Expect::present($this->account, 'My account was expected');
        Expect::same($table->getColumn(0), Vocabulary::describeIntents($account->accountIntents));
    }

    #[Then('mon compte est enregistré avec :')]
    public function myAccountIsStoredWith(TableNode $table): void
    {
        $me = $this->scenario->me();

        Expect::describes(Vocabulary::rows($table), Vocabulary::describeAccount($me, $this->application->accounts->get($me->accountId()), $this->scenario->myPerson()));
    }

    #[Then('le refus est réservé aux administrateurs')]
    public function theRefusalIsForAdministratorsOnly(): void
    {
        $refusal = $this->application->refusal();

        Expect::same([ErrorType::NotAllowed, 'administratorsOnly'], [$refusal?->type, $refusal?->reason]);
    }

    #[Then('le compte :name n\'a plus de logo')]
    public function theAccountHasNoLogoAnyMore(string $name): void
    {
        $account = $this->application->accounts->get($this->scenario->accountIdOf($name));

        Expect::same(null, StateOf::the($account)->objectOrNull('logo', File::class));
    }

    /**
     * The administrator who sets the account's logo for the scenario. They are registered the first time they act.
     */
    private function administratorOf(string $account): Member
    {
        return $this->administrators[$account] ??= $this->scenario->aMemberOf('l\'administrateur de '.$account, $account, ...Role::cases());
    }

    private function storedImage(string $fileName): File
    {
        $this->scenario->iHaveAnImage($fileName, 1024);

        return new File($this->application->storage->add($this->scenario->upload($fileName)), 'png', 1024);
    }
}
