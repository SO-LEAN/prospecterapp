<?php

declare(strict_types=1);

namespace Tests\Core\Double;

use Prospecter\Core\Accounts\Application\Platforms\MyPlatform;
use Prospecter\Core\Accounts\Application\Platforms\MyPlatforms;
use Prospecter\Core\Accounts\Application\Port\MyPlatformsRetriever;
use Prospecter\Core\Accounts\Domain\Exception\UnknownMember;
use Prospecter\Core\Accounts\Domain\Model\Platform;
use Prospecter\Core\Accounts\Domain\Model\Platforms;
use Prospecter\Core\SharedKernel\Domain\Identity\MemberId;

/**
 * Reads the platforms of the members that the in-memory repository saved, as the adapter reads the member's item.
 */
final readonly class InMemoryMyPlatformsRetriever implements MyPlatformsRetriever
{
    public function __construct(private InMemoryDatabase $database)
    {
    }

    public function of(MemberId $me): MyPlatforms
    {
        $member = $this->database->member((string) $me) ?? throw UnknownMember::identifiedBy($me);
        $platforms = StateOf::the($member)->object('platforms', Platforms::class);

        return new MyPlatforms(array_map(static fn (Platform $platform): MyPlatform => new MyPlatform($platform->address, $platform->host()), $platforms->all()));
    }
}
