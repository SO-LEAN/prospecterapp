<?php

declare(strict_types=1);

namespace Prospecter\Core\PersonalData\Application\Contact\CompareWithContact;

use Prospecter\Core\SharedKernel\Application\Response\Comparison;

final class KeptComparison implements CompareWithContactOutput
{
    public private(set) Comparison $comparison;

    public function present(Comparison $comparison): void
    {
        $this->comparison = $comparison;
    }
}
