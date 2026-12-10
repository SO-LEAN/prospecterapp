<?php

declare(strict_types=1);

namespace App\Accounts\Persistence;

use App\Shared\Persistence\Table;
use App\Shared\Typed;
use Prospecter\Core\Accounts\Application\Platforms\MyPlatform;
use Prospecter\Core\Accounts\Application\Platforms\MyPlatforms;
use Prospecter\Core\Accounts\Application\Port\MyPlatformsRetriever;
use Prospecter\Core\Accounts\Domain\Exception\UnknownMember;
use Prospecter\Core\Accounts\Domain\Model\Platform;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;
use Symfony\Component\DependencyInjection\Attribute\Target;

/**
 * Reads the platforms in the member's item (`MEMBER#<id>` / `MEMBER`) that `DynamoMemberRepository` writes. It does
 * not restore the member (ADR 0088).
 */
final readonly class DynamoMyPlatformsRetriever implements MyPlatformsRetriever
{
    public function __construct(#[Target] private Table $accountsTable)
    {
    }

    public function of(MemberId $me): MyPlatforms
    {
        $member = Typed::document(($this->accountsTable->item(AccountsKeys::member($me->value), AccountsKeys::MEMBER) ?? throw UnknownMember::identifiedBy($me))['member']);
        $platforms = PlatformsDocument::restore($member['platforms'] ?? null);

        return new MyPlatforms(array_map(static fn (Platform $platform): MyPlatform => new MyPlatform($platform->address, $platform->host()), $platforms->all()));
    }
}
