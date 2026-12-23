<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Model;

use Prospecter\Core\SharedKernel\Domain\Link\ExternalReferences;

final readonly class WebPresence
{
    public function __construct(
        public ExternalReferences $references,
        public ?Website $website = null,
    ) {
    }
}
