<?php

declare(strict_types=1);

namespace App\Accounts\Persistence;

use App\Shared\Persistence\Documents;
use App\Shared\Persistence\Hydrator;
use App\Shared\Persistence\Table;
use App\Shared\Typed;
use Prospecter\Core\Accounts\Domain\Exception\UnknownAccount;
use Prospecter\Core\Accounts\Domain\Model\Account;
use Prospecter\Core\Accounts\Domain\Repository\AccountRepository;
use Prospecter\Core\SharedKernel\Domain\Company\LegalIdentity;
use Prospecter\Core\SharedKernel\Domain\Contact\Address;
use Prospecter\Core\SharedKernel\Domain\Contact\ContactDetails;
use Prospecter\Core\SharedKernel\Domain\File\File;
use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Location\GeoPoint;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * The accounts in the Accounts table (ADR 0048). Each account is a document under `ACCOUNT#<id>` / `ACCOUNT`.
 * `GSI1` lists every account under `ACCOUNTS`, by id.
 */
final readonly class DynamoAccountRepository implements AccountRepository
{
    public function __construct(#[Target] private Table $accountsTable)
    {
    }

    public function get(AccountId $id): Account
    {
        $item = $this->accountsTable->item(AccountsKeys::account($id->value), AccountsKeys::ACCOUNT) ?? throw UnknownAccount::identifiedBy($id);
        $document = Typed::document($item['account']);

        return Hydrator::restore(Account::class, [
            'id' => new AccountId(Typed::string($document['id'])),
            'legalIdentity' => Documents::legalIdentityOf($document['legalIdentity']),
            'contactDetails' => Documents::contactDetailsOf($document['contactDetails']),
            'logo' => Documents::fileOf($document['logo']),
            'address' => Documents::addressOf($document['address'] ?? null),
            'geoPoint' => Documents::geoPointOf($document['geoPoint'] ?? null),
            'twoFactorRequired' => Typed::bool($document['twoFactorRequired'] ?? false),
            'createdAt' => Documents::momentOf(Typed::string($document['createdAt'])),
            'modifiedAt' => Documents::momentOf(Typed::string($document['modifiedAt'])),
        ]);
    }

    public function save(Account $account): void
    {
        $state = Hydrator::stateOf($account);

        $this->accountsTable->transact([$this->accountsTable->putting(self::itemOf([
            'id' => Typed::object($state['id'], AccountId::class)->value,
            'legalIdentity' => Documents::legalIdentity(Typed::object($state['legalIdentity'], LegalIdentity::class)),
            'contactDetails' => Documents::contactDetails(Typed::object($state['contactDetails'], ContactDetails::class)),
            'logo' => Documents::file(Typed::objectOrNull($state['logo'], File::class)),
            'address' => Documents::address(Typed::objectOrNull($state['address'], Address::class)),
            'geoPoint' => Documents::geoPoint(Typed::objectOrNull($state['geoPoint'], GeoPoint::class)),
            'twoFactorRequired' => Typed::bool($state['twoFactorRequired']),
            'createdAt' => Documents::moment(Typed::object($state['createdAt'], \DateTimeImmutable::class)),
            'modifiedAt' => Documents::moment(Typed::object($state['modifiedAt'], \DateTimeImmutable::class)),
        ]))]);
    }

    /**
     * Rewrites every account's item with its key in the accounts' list. A table written before the accounts were
     * listed needs this once.
     */
    public function writeTheKeysAgain(): int
    {
        $items = $this->accountsTable->scan(AccountsKeys::ACCOUNT.'#');
        $this->accountsTable->batch(array_map(static fn (array $item): array => self::itemOf(Typed::document($item['account'])), $items));

        return count($items);
    }

    /**
     * @param array<string, mixed> $document
     *
     * @return array{PK: string, SK: string, ...}
     */
    private static function itemOf(array $document): array
    {
        $id = Typed::string($document['id']);

        return [
            'PK' => AccountsKeys::account($id),
            'SK' => AccountsKeys::ACCOUNT,
            'GSI1PK' => AccountsKeys::ALL_ACCOUNTS,
            'GSI1SK' => $id,
            'account' => $document,
        ];
    }
}
