<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Model;

final readonly class OrganizationCorrespondent extends Correspondent
{
    public function __construct(OrganizationId $organization)
    {
        parent::__construct($organization, null, [$organization]);
    }
}
