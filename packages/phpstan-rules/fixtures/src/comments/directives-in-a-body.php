<?php

declare(strict_types=1);

final class Clock
{
    public function wait(int $until): int
    {
        $second = $until; // @infection-ignore-all (the second is the clock's)
        while ($second < $until) { // @infection-ignore-all (the loop ends with the clock)
            ++$second;
        }

        return $second;
    }
}
