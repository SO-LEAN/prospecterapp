<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Domain\Exception;

use Prospecter\Core\Connectors\Domain\Model\Provider;
use Prospecter\Core\SharedKernel\Domain\Exception\NotAllowed;

final class AccessNotGranted extends NotAllowed
{
    public static function by(Provider $provider, ?\Throwable $previous = null): self
    {
        return self::because(sprintf('%s did not grant access', ucfirst($provider->value)), previous: $previous);
    }
}
