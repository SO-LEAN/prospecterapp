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
 * Cognito keeps the one its person signs in with. `GSI1` lists each sign-up by its id under the list it stands in,
 * `SIGN_UPS#<list>`, and `GSI2` under its status, `SIGN_UPS_WITH#<status>`.
 */
final readonly class DynamoSignUpRepository implements SignUpRepository
{
    public function __construct(#[Target] private Table $accountsTable)
    {
    }

    public function get(SignUpId $id): SignUp
    {
        $item = $this->accountsTable->item(AccountsKeys::signUp($id->value), AccountsKeys::SIGN_UP) ?? throw UnknownSignUp::identifiedBy($id);

        return self::restore(Typed::document($item['signUp']));
    }

    public function save(SignUp $signUp): void
    {
        $this->accountsTable->transact([$this->accountsTable->putting(self::itemOf($signUp))]);
    }

    /**
     * Rewrites every sign-up's item with its key in the list it stands in. A table written before the sign-ups were
     * listed needs this once.
     */
    public function writeTheKeysAgain(): int
    {
        $items = $this->accountsTable->scan(AccountsKeys::SIGN_UP.'#');
        $this->accountsTable->batch(array_map(static fn (array $item): array => self::itemOf(self::restore(Typed::document($item['signUp']))), $items));

        return count($items);
    }

    /**
     * @param array<string, mixed> $document
     */
    private static function restore(array $document): SignUp
    {
        return Hydrator::restore(SignUp::class, [
            'id' => new SignUpId(Typed::string($document['id'])),
            'accountId' => new AccountId(Typed::string($document['accountId'])),
            'legalIdentity' => Documents::legalIdentityOf($document['legalIdentity']),
            'status' => SignUpStatus::from(Typed::string($document['status'])),
            'createdAt' => Documents::momentOf(Typed::string($document['createdAt'])),
            'modifiedAt' => Documents::momentOf(Typed::string($document['modifiedAt'])),
            'attempts' => AttemptsDocument::restore($document),
        ]);
    }

    /**
     * @return array{PK: string, SK: string, ...}
     */
    private static function itemOf(SignUp $signUp): array
    {
        $state = Hydrator::stateOf($signUp);
        $id = Typed::object($state['id'], SignUpId::class)->value;
        $status = Typed::object($state['status'], SignUpStatus::class)->value;

        return [
            'PK' => AccountsKeys::signUp($id),
            'SK' => AccountsKeys::SIGN_UP,
            'GSI1PK' => AccountsKeys::signUpsIn($signUp->listedIn()->value),
            'GSI1SK' => $id,
            'GSI2PK' => AccountsKeys::signUpsWith($status),
            'GSI2SK' => $id,
            'signUp' => [
                'id' => $id,
                'accountId' => Typed::object($state['accountId'], AccountId::class)->value,
                'legalIdentity' => Documents::legalIdentity(Typed::object($state['legalIdentity'], LegalIdentity::class)),
                'status' => $status,
                'createdAt' => Documents::moment(Typed::object($state['createdAt'], \DateTimeImmutable::class)),
                'modifiedAt' => Documents::moment(Typed::object($state['modifiedAt'], \DateTimeImmutable::class)),
                'attempts' => Typed::int($state['attempts']),
            ],
        ];
    }
}
