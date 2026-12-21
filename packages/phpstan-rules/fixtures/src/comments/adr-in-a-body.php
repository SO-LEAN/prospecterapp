<?php

declare(strict_types=1);

final class Subsidiary
{
    public function depth(): int
    {
        // one level of holdings only (ADR 0042)
        return 1;
    }
}
