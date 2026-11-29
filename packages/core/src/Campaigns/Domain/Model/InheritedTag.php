<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Domain\Model;

/**
 * A tag that a contact carries because organizations that name it carry it: put on them by hand, or set by where they
 * are. It is geographic when it comes from where they are.
 */
final readonly class InheritedTag
{
    /**
     * @param list<OrganizationId> $from sorted by id
     */
    public function __construct(public Tag $tag, public array $from, public bool $geographic)
    {
    }
}
