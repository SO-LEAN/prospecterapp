<?php

declare(strict_types=1);

namespace Tests\Core\Domain;

use PHPUnit\Framework\TestCase;
use Prospecter\Core\Accounts\Domain\Event\OrganizationSignedUpAgain;
use Prospecter\Core\Accounts\Domain\Event\SignUpAccepted;
use Prospecter\Core\Accounts\Domain\Event\SignUpFrozen;
use Prospecter\Core\Accounts\Domain\Event\SignUpRefused;
use Prospecter\Core\Accounts\Domain\Exception\SignUpIntentNotOffered;
use Prospecter\Core\Accounts\Domain\Exception\SignUpWithoutCorporateName;
use Prospecter\Core\Accounts\Domain\Model\ProfileId;
use Prospecter\Core\Accounts\Domain\Model\SignUp;
use Prospecter\Core\Accounts\Domain\Model\SignUpId;
use Prospecter\Core\Accounts\Domain\Model\SignUpIntent;
use Prospecter\Core\Accounts\Domain\Model\SignUpList;
use Prospecter\Core\Accounts\Domain\Model\SignUpStatus;
use Prospecter\Core\Accounts\Domain\Rule\SignUpPossibilities;
use Prospecter\Core\SharedKernel\Domain\Company\LegalIdentity;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Tests\Core\Double\StateOf;

/**
 * A sign-up offers each intent exactly when its status allows it: a confirmed one is accepted, refused or frozen, a
 * frozen one accepted or refused later, a refused one signed up again. Otherwise, it refuses it.
 */
final class SignUpIntentsTest extends TestCase
{
    private const string SIGN_UP = '019b0000-0000-7000-8000-000000000567';
    private const string ACCOUNT = '019b0000-0000-7000-8000-000000000568';
    private const string FOUNDER_PROFILE = '019b0000-0000-7000-8000-000000000569';
    private const string NOW = '2026-12-14 10:00';

    public function testASignUpAwaitingItsValidationIsAcceptedRefusedOrFrozen(): void
    {
        $this->assertSame([SignUpIntent::Accept, SignUpIntent::Refuse, SignUpIntent::Freeze], SignUpPossibilities::given(SignUpStatus::AwaitingValidation));
    }

    public function testAFrozenSignUpIsAcceptedOrRefusedLater(): void
    {
        $this->assertSame([SignUpIntent::Accept, SignUpIntent::Refuse], SignUpPossibilities::given(SignUpStatus::Frozen));
    }

    public function testARefusedSignUpIsOnlySignedUpAgain(): void
    {
        $this->assertSame([SignUpIntent::SignUpAgain], SignUpPossibilities::given(SignUpStatus::Refused));
    }

    public function testAnUnconfirmedSignUpOffersNothing(): void
    {
        $this->assertSame([], SignUpPossibilities::given(SignUpStatus::AwaitingConfirmation));
    }

    public function testAnAcceptedSignUpOffersNothing(): void
    {
        $this->assertSame([], SignUpPossibilities::given(SignUpStatus::Accepted));
    }

    public function testAcceptingRecordsItsEventWithTheFounderSProfile(): void
    {
        $signUp = $this->aSignUpAwaitingItsValidation();
        $signUp->accept(new ProfileId(self::FOUNDER_PROFILE), $this->now());

        $this->assertEquals([new SignUpAccepted(new AccountId(self::ACCOUNT), new SignUpId(self::SIGN_UP), new ProfileId(self::FOUNDER_PROFILE), $this->now())], $signUp->releaseEvents());
    }

    public function testRefusingRecordsItsEvent(): void
    {
        $signUp = $this->aSignUpAwaitingItsValidation();
        $signUp->refuse($this->now());

        $this->assertEquals([new SignUpRefused(new AccountId(self::ACCOUNT), new SignUpId(self::SIGN_UP), $this->now())], $signUp->releaseEvents());
    }

    public function testFreezingRecordsItsEvent(): void
    {
        $signUp = $this->aSignUpAwaitingItsValidation();
        $signUp->freeze($this->now());

        $this->assertEquals([new SignUpFrozen(new AccountId(self::ACCOUNT), new SignUpId(self::SIGN_UP), $this->now())], $signUp->releaseEvents());
    }

    public function testAFrozenSignUpIsAcceptedLater(): void
    {
        $signUp = $this->aSignUpAwaitingItsValidation();
        $signUp->freeze($this->now());
        $signUp->releaseEvents();
        $signUp->accept(new ProfileId(self::FOUNDER_PROFILE), $this->now());

        $this->assertEquals([new SignUpAccepted(new AccountId(self::ACCOUNT), new SignUpId(self::SIGN_UP), new ProfileId(self::FOUNDER_PROFILE), $this->now())], $signUp->releaseEvents());
    }

    public function testAnUnconfirmedSignUpIsNotAccepted(): void
    {
        $signUp = $this->anUnconfirmedSignUp();

        $this->assertNotOffered('awaitingConfirmation', 'Accept', fn () => $signUp->accept(new ProfileId(self::FOUNDER_PROFILE), $this->now()));
    }

    public function testAnAcceptedSignUpIsNotRefused(): void
    {
        $signUp = $this->aSignUpAwaitingItsValidation();
        $signUp->accept(new ProfileId(self::FOUNDER_PROFILE), $this->now());

        $this->assertNotOffered('accepted', 'Refuse', fn () => $signUp->refuse($this->now()));
    }

    public function testAFrozenSignUpIsNotFrozenAgain(): void
    {
        $signUp = $this->aSignUpAwaitingItsValidation();
        $signUp->freeze($this->now());

        $this->assertNotOffered('frozen', 'Freeze', fn () => $signUp->freeze($this->now()));
    }

    public function testSigningUpAgainAfterARefusalRecordsItsEvent(): void
    {
        $signUp = $this->aSignUpAwaitingItsValidation();
        $signUp->refuse($this->now());
        $signUp->releaseEvents();
        $signUp->signUpAgain(new LegalIdentity('Atelier Martin & fils', 'SARL'), $this->now());

        $this->assertEquals([new OrganizationSignedUpAgain(new AccountId(self::ACCOUNT), new SignUpId(self::SIGN_UP), $this->now())], $signUp->releaseEvents());
    }

    public function testASignUpAwaitingItsValidationIsNotSignedUpAgain(): void
    {
        $signUp = $this->aSignUpAwaitingItsValidation();

        $this->assertNotOffered('awaitingValidation', 'SignUpAgain', fn () => $signUp->signUpAgain(new LegalIdentity('Atelier Martin'), $this->now()));
    }

    public function testSigningUpAgainNeedsTheCorporateName(): void
    {
        $signUp = $this->aSignUpAwaitingItsValidation();
        $signUp->refuse($this->now());

        try {
            $signUp->signUpAgain(new LegalIdentity(null, 'SARL'), $this->now());
            $this->fail('The sign-up should have refused');
        } catch (SignUpWithoutCorporateName $refusal) {
            $this->assertSame(['A sign-up needs its organization\'s corporate name', 'corporateName'], [$refusal->getMessage(), $refusal->field]);
        }
    }

    public function testSigningUpAgainCountsTheAttempts(): void
    {
        $signUp = $this->aSignUpAwaitingItsValidation();
        $this->assertSame(1, StateOf::the($signUp)->value('attempts'));
        $signUp->refuse($this->now());
        $signUp->signUpAgain(new LegalIdentity('Atelier Martin'), $this->now());

        $this->assertSame(2, StateOf::the($signUp)->value('attempts'));
    }

    public function testAnUnconfirmedSignUpIsListedToConfirm(): void
    {
        $this->assertSame(SignUpList::ToConfirm, $this->anUnconfirmedSignUp()->listedIn());
    }

    public function testASignUpAwaitingItsValidationIsListedToValidate(): void
    {
        $this->assertSame(SignUpList::ToValidate, $this->aSignUpAwaitingItsValidation()->listedIn());
    }

    public function testAFrozenSignUpIsStillListedToValidate(): void
    {
        $signUp = $this->aSignUpAwaitingItsValidation();
        $signUp->freeze($this->now());

        $this->assertSame(SignUpList::ToValidate, $signUp->listedIn());
    }

    public function testARefusedSignUpIsListedApart(): void
    {
        $signUp = $this->aSignUpAwaitingItsValidation();
        $signUp->refuse($this->now());

        $this->assertSame(SignUpList::Refused, $signUp->listedIn());
    }

    public function testAnAcceptedSignUpIsListedAccepted(): void
    {
        $signUp = $this->aSignUpAwaitingItsValidation();
        $signUp->accept(new ProfileId(self::FOUNDER_PROFILE), $this->now());

        $this->assertSame(SignUpList::Accepted, $signUp->listedIn());
    }

    private function assertNotOffered(string $status, string $offered, \Closure $intent): void
    {
        try {
            $intent();
            $this->fail('The sign-up should have refused');
        } catch (SignUpIntentNotOffered $refusal) {
            $this->assertSame(['The sign-up does not offer this in its status', ['signUp' => self::SIGN_UP, 'status' => $status, 'intent' => $offered]], [$refusal->getMessage(), $refusal->context]);
        }
    }

    private function anUnconfirmedSignUp(): SignUp
    {
        $signUp = SignUp::start(new SignUpId(self::SIGN_UP), new AccountId(self::ACCOUNT), new LegalIdentity('Atelier Martin'), $this->now());
        $signUp->releaseEvents();

        return $signUp;
    }

    private function aSignUpAwaitingItsValidation(): SignUp
    {
        $signUp = $this->anUnconfirmedSignUp();
        $signUp->confirm($this->now());
        $signUp->releaseEvents();

        return $signUp;
    }

    private function now(): \DateTimeImmutable
    {
        return new \DateTimeImmutable(self::NOW);
    }
}
