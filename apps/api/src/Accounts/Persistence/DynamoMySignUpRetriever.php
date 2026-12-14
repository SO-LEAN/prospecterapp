<?php

declare(strict_types=1);

namespace App\Accounts\Persistence;

use App\Shared\Persistence\Documents;
use App\Shared\Persistence\Table;
use App\Shared\Typed;
use Prospecter\Core\Accounts\Application\Port\MySignUpRetriever;
use Prospecter\Core\Accounts\Application\SignUp\MySignUp;
use Prospecter\Core\Accounts\Domain\Exception\UnknownSignUp;
use Prospecter\Core\Accounts\Domain\Model\SignUpId;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Reads a sign-up in its item (`SIGN_UP#<id>` / `SIGN_UP`) that `DynamoSignUpRepository` writes. It does not restore
 * the sign-up (ADR 0088).
 */
final readonly class DynamoMySignUpRetriever implements MySignUpRetriever
{
    public function __construct(#[Target] private Table $accountsTable)
    {
    }

    public function of(SignUpId $id): MySignUp
    {
        $item = $this->accountsTable->item(AccountsKeys::signUp($id->value), AccountsKeys::SIGN_UP) ?? throw UnknownSignUp::identifiedBy($id);
        $signUp = Typed::document($item['signUp']);
        $legalIdentity = Documents::legalIdentityOf($signUp['legalIdentity']);

        return new MySignUp($id->value, $legalIdentity->corporateName, $legalIdentity->form, Typed::string($signUp['status']));
    }
}
