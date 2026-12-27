<?php

declare(strict_types=1);

namespace Prospecter\Core\Campaigns\Domain\Model;

final readonly class InheritedTag
{
    /**
     * @param list<OrganizationId> $from
     */
    public function __construct(public Tag $tag, public array $from, public bool $geographic)
    {
    }
}
