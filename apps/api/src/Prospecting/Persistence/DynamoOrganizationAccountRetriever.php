<?php

declare(strict_types=1);

namespace App\Prospecting\Persistence;

use App\Shared\Persistence\Table;
use App\Shared\Typed;
use Prospecter\Core\Prospecting\Application\Organization\OrganizationAccount;
use Prospecter\Core\Prospecting\Application\Organization\OrganizationAccounts;
use Prospecter\Core\Prospecting\Application\Port\OrganizationAccountRetriever;
use Prospecter\Core\Prospecting\Domain\Model\OrganizationId;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Reads the organizations' account and email, in one batch, from the items that `DynamoOrganizationRepository`
 * writes. It does not restore the organizations (ADR 0088).
 */
final readonly class DynamoOrganizationAccountRetriever implements OrganizationAccountRetriever
{
    public function __construct(#[Target] private Table $prospectingTable)
    {
    }

    /**
     * @param list<OrganizationId> $ids
     */
    public function ofIds(array $ids): OrganizationAccounts
    {
        $items = $this->prospectingTable->items(array_map(static fn (OrganizationId $id): array => [OrganizationKeys::organization($id->value), OrganizationKeys::ORGANIZATION], $ids));

        return new OrganizationAccounts(array_map(self::accountOf(...), $items));
    }

    /**
     * @param array<string, mixed> $item
     */
    private static function accountOf(array $item): OrganizationAccount
    {
        $organization = Typed::document($item['organization']);

        return new OrganizationAccount(Typed::string($organization['id']), Typed::string($organization['accountId']), Typed::stringOrNull(Typed::document($organization['contactDetails'])['email'] ?? null));
    }
}
