<?php

declare(strict_types=1);

namespace Tests\App\Accounts;

use App\Shared\Persistence\Hydrator;
use Prospecter\Core\Accounts\Domain\Exception\UnknownSignUp;
use Prospecter\Core\Accounts\Domain\Model\SignUp;
use Prospecter\Core\Accounts\Domain\Model\SignUpId;
use Prospecter\Core\Accounts\Domain\Model\SignUpStatus;
use Prospecter\Core\Accounts\Domain\Repository\SignUpRepository;
use Prospecter\Core\SharedKernel\Domain\Company\LegalIdentity;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Tests\App\Base\ApiTestCase;

/**
 * The sign-ups in the Accounts table, under `SIGN_UP#<id>` / `SIGN_UP`, restored as they were saved.
 */
class DynamoSignUpRepositoryTest extends ApiTestCase
{
    private const string CONFIRMED_AT = '2026-12-09T10:00:00+00:00';

    public function testASignUpIsRestoredAsItWasSaved(): void
    {
        $id = new SignUpId(self::newIdentity());
        $accountId = new AccountId(self::newIdentity());
        $this->repository()->save(SignUp::start($id, $accountId, new LegalIdentity('Atelier Martin', 'SARL'), new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS)));
        $signUp = $this->repository()->get($id);
        $signUp->confirm(new \DateTimeImmutable(self::CONFIRMED_AT));
        $this->repository()->save($signUp);

        $this->assertEquals([
            'id' => $id,
            'accountId' => $accountId,
            'legalIdentity' => new LegalIdentity('Atelier Martin', 'SARL'),
            'status' => SignUpStatus::AwaitingValidation,
            'createdAt' => new \DateTimeImmutable(self::THE_MOMENT_OF_THE_TESTS),
            'modifiedAt' => new \DateTimeImmutable(self::CONFIRMED_AT),
        ], array_diff_key(Hydrator::stateOf($this->repository()->get($id)), ['recordedEvents' => true]));
    }

    public function testASignUpNeverSavedIsUnknown(): void
    {
        $id = new SignUpId(self::newIdentity());

        $this->expectException(UnknownSignUp::class);
        $this->expectExceptionMessageIs(sprintf('Sign-up %s not found', $id));

        $this->repository()->get($id);
    }

    private function repository(): SignUpRepository
    {
        return self::service(SignUpRepository::class);
    }
}
