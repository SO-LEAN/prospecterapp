<?php

declare(strict_types=1);

namespace App\Accounts\Persistence;

use App\Shared\Persistence\Documents;
use App\Shared\Persistence\Hydrator;
use App\Shared\Persistence\Table;
use App\Shared\Typed;
use Prospecter\Core\Accounts\Domain\Exception\UnknownSignUp;
use Prospecter\Core\Accounts\Domain\Model\SignUp;
use Prospecter\Core\Accounts\Domain\Model\SignUpId;
use Prospecter\Core\Accounts\Domain\Model\SignUpStatus;
use Prospecter\Core\Accounts\Domain\Repository\SignUpRepository;
use Prospecter\Core\SharedKernel\Domain\Company\LegalIdentity;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * The sign-ups in the Accounts table. Each sign-up is a document under `SIGN_UP#<id>` / `SIGN_UP`. It keeps no email:
 * Cognito keeps the one its person signs in with.
 */
final readonly class DynamoSignUpRepository implements SignUpRepository
{
    public function __construct(#[Target] private Table $accountsTable)
    {
    }

    public function get(SignUpId $id): SignUp
    {
        $item = $this->accountsTable->item(AccountsKeys::signUp($id->value), AccountsKeys::SIGN_UP) ?? throw UnknownSignUp::identifiedBy($id);
        $document = Typed::document($item['signUp']);

        return Hydrator::restore(SignUp::class, [
            'id' => $id,
            'accountId' => new AccountId(Typed::string($document['accountId'])),
            'legalIdentity' => Documents::legalIdentityOf($document['legalIdentity']),
            'status' => SignUpStatus::from(Typed::string($document['status'])),
            'createdAt' => Documents::momentOf(Typed::string($document['createdAt'])),
            'modifiedAt' => Documents::momentOf(Typed::string($document['modifiedAt'])),
            'attempts' => Typed::intOrNull($document['attempts'] ?? null) ?? 1,
        ]);
    }

    public function save(SignUp $signUp): void
    {
        $state = Hydrator::stateOf($signUp);
        $id = Typed::object($state['id'], SignUpId::class)->value;

        $this->accountsTable->transact([$this->accountsTable->putting([
            'PK' => AccountsKeys::signUp($id),
            'SK' => AccountsKeys::SIGN_UP,
            'signUp' => [
                'id' => $id,
                'accountId' => Typed::object($state['accountId'], AccountId::class)->value,
                'legalIdentity' => Documents::legalIdentity(Typed::object($state['legalIdentity'], LegalIdentity::class)),
                'status' => Typed::object($state['status'], SignUpStatus::class)->value,
                'createdAt' => Documents::moment(Typed::object($state['createdAt'], \DateTimeImmutable::class)),
                'modifiedAt' => Documents::moment(Typed::object($state['modifiedAt'], \DateTimeImmutable::class)),
                'attempts' => Typed::int($state['attempts']),
            ],
        ])]);
    }
}
