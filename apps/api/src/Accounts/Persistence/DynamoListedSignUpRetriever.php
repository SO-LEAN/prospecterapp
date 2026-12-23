<?php

declare(strict_types=1);

namespace App\Accounts\Persistence;

use App\Shared\Persistence\Documents;
use App\Shared\Persistence\Table;
use App\Shared\Typed;
use Prospecter\Core\Accounts\Application\Port\ListedSignUpRetriever;
use Prospecter\Core\Accounts\Application\SignUp\ListedSignUp;
use Prospecter\Core\Accounts\Application\SignUp\SignUpPage;
use Prospecter\Core\Accounts\Domain\Exception\UnknownSignUp;
use Prospecter\Core\Accounts\Domain\Model\SignUpId;
use Prospecter\Core\Accounts\Domain\Model\SignUpIntent;
use Prospecter\Core\Accounts\Domain\Model\SignUpList;
use Prospecter\Core\Accounts\Domain\Model\SignUpStatus;
use Prospecter\Core\Accounts\Domain\Rule\SignUpPossibilities;
use Symfony\Component\DependencyInjection\Attribute\Target;

final readonly class DynamoListedSignUpRetriever implements ListedSignUpRetriever
{
    private const string BEFORE_EVERY_ID = '0';

    public function __construct(#[Target] private Table $accountsTable)
    {
    }

    public function sliceIn(SignUpList $list, ?string $after, int $max): SignUpPage
    {
        $items = $this->accountsTable->queryAfter(AccountsKeys::signUpsIn($list->value), Table::BY_GSI1, $after ?? self::BEFORE_EVERY_ID, $max + 1);
        $slice = Documents::slice(array_map(static fn (array $item): ListedSignUp => self::listed(Typed::document($item['signUp'])), $items), $max, static fn (ListedSignUp $signUp): string => $signUp->id);

        return new SignUpPage($slice->content, $slice->next);
    }

    public function of(SignUpId $id): ListedSignUp
    {
        $item = $this->accountsTable->item(AccountsKeys::signUp($id->value), AccountsKeys::SIGN_UP) ?? throw UnknownSignUp::identifiedBy($id);

        return self::listed(Typed::document($item['signUp']));
    }

    public function countWith(SignUpStatus $status): int
    {
        return $this->accountsTable->count(AccountsKeys::signUpsWith($status->value), Table::BY_GSI2);
    }

    /**
     * @param array<string, mixed> $signUp
     */
    private static function listed(array $signUp): ListedSignUp
    {
        $legalIdentity = Documents::legalIdentityOf($signUp['legalIdentity']);
        $status = SignUpStatus::from(Typed::string($signUp['status']));

        return new ListedSignUp(
            Typed::string($signUp['id']),
            $legalIdentity->corporateName,
            $legalIdentity->form,
            $status->value,
            AttemptsDocument::restore($signUp),
            array_map(static fn (SignUpIntent $intent): string => $intent->name, SignUpPossibilities::given($status)),
            Documents::momentOf(Typed::string($signUp['createdAt'])),
            Documents::momentOf(Typed::string($signUp['modifiedAt'])),
        );
    }
}
