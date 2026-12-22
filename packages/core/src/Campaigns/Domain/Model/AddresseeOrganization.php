<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Domain\Model;

final readonly class AddresseeOrganization
{
    public function __construct(
        public string $name,
        public ?\DateTimeImmutable $attachedAt,
    ) {
    }

    /**
     * @param list<self> $organizations
     */
    public static function shownAmong(array $organizations): ?self
    {
        return array_reduce($organizations, static fn (?self $shown, self $organization): self => null === $shown || $organization->isMoreRecentThan($shown) ? $organization : $shown);
    }

    /**
     * PHP orders any moment after none.
     */
    private function isMoreRecentThan(self $other): bool
    {
        return $this->attachedAt > $other->attachedAt;
    }
}
