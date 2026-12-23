<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Application\Organization\SearchEstablishments;

use Prospecter\Core\Prospecting\Application\Organization\FindEstablishments\FindEstablishmentsOutput;

final class KeptEstablishments implements SearchEstablishmentsOutput, FindEstablishmentsOutput
{
    /** @var list<FoundEstablishment> */
    public private(set) array $establishments = [];

    public function present(array $establishments): void
    {
        $this->establishments = $establishments;
    }
}
