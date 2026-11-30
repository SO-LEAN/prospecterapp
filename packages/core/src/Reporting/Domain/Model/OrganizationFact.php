<?php

declare(strict_types=1);

namespace Prospecter\Core\Reporting\Domain\Model;

use Prospecter\Core\SharedKernel\Domain\Identity\AccountId;
use Prospecter\Core\SharedKernel\Domain\Location\InseeGeography;

/**
 * An organization that an account prospects, whether or not it is placed on the map, and the INSEE code of the French
 * region its municipality lies in, if any (ADR 0244). A located organization counts in its region.
 */
final readonly class OrganizationFact implements Fact
{
    public function __construct(
        public AccountId $accountId,
        public OrganizationId $id,
        public int $revision,
        public bool $present,
        public bool $located,
        public ?string $region = null,
    ) {
    }

    // @phpstan-ignore prospecter.parameters (a value object lists its fields, as its constructor does)
    public static function locatedIn(AccountId $accountId, OrganizationId $id, int $revision, bool $present, bool $located, ?string $municipalityCode, ?string $country): self
    {
        return new self($accountId, $id, $revision, $present, $located, InseeGeography::municipality($municipalityCode, $country)?->region->code);
    }

    public function contribution(): FiguresChange
    {
        if (!$this->present) {
            return FiguresChange::none();
        }

        if (!$this->located) {
            return new FiguresChange(activeOrganizations: 1);
        }

        return new FiguresChange(activeOrganizations: 1, locatedOrganizations: 1, locatedByRegion: null === $this->region ? [] : [$this->region => 1]);
    }
}
