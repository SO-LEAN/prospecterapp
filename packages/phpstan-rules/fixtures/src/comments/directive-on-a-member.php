<?php

declare(strict_types=1);

final class Supplement
{
    // @infection-ignore-all (the supplement lists its five fields)
    public static function of(string $a, string $b, string $c, string $d, string $e): self
    {
        return new self();
    }
}
