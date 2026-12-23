<?php

declare(strict_types=1);

namespace Prospecter\Core\Connectors\Domain\Model;

final readonly class RefreshToken implements \Stringable
{
    public function __construct(public string $value)
    {
        if ('' === $value) {
            throw new \InvalidArgumentException('A refresh token is never empty');
        }
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
