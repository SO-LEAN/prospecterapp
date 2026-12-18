<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\SearchProspectedOrganizations;

use Prospecter\Core\SharedKernel\Domain\Search\Slice;

/**
 * A slice of the organizations an account prospects, as a list shows them. A search by tags counts every organization
 * it keeps.
 */
final readonly class FoundOrganizationPage
{
    /**
     * @param list<FoundOrganization> $organizations
     * @param string|null             $next          the next slice's cursor, null when this one is the last
     * @param int|null                $found         how many organizations the search keeps in all, null when it counts none
     */
    private function __construct(
        public array $organizations,
        public ?string $next,
        public ?int $found = null,
    ) {
    }

    /**
     * The same slice, its organizations replaced.
     *
     * @param list<FoundOrganization> $organizations
     */
    public function with(array $organizations): self
    {
        return new self($organizations, $this->next, $this->found);
    }

    /**
     * The same slice, with how many organizations the search keeps in all.
     */
    public function counted(int $found): self
    {
        return new self($this->organizations, $this->next, $found);
    }

    /**
     * @param Slice<FoundOrganization> $slice
     */
    public static function of(Slice $slice): self
    {
        return new self($slice->content, $slice->next);
    }
}
