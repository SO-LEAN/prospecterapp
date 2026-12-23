<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\CompareWithOrganization;

use Prospecter\Core\SharedKernel\Application\Response\Comparison;

final class KeptComparison implements CompareWithOrganizationOutput
{
    public private(set) Comparison $comparison;

    public function present(Comparison $comparison): void
    {
        $this->comparison = $comparison;
    }
}
