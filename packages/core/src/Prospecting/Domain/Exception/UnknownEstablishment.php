<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Exception;

use Prospecter\Core\SharedKernel\Domain\Company\Siret;
use Prospecter\Core\SharedKernel\Domain\Exception\NotFound;

final class UnknownEstablishment extends NotFound
{
    public static function withSiret(Siret $siret): self
    {
        return new self(sprintf('The directory knows no establishment with SIRET %s', $siret->value));
    }
}
