<?php

declare(strict_types=1);

namespace App\Consistency;

/**
 * The sizes of one or more accounts, summed up: the largest account, the median and the total. The largest is the
 * account with the most follow-ups, since the lists ordered by follow-up read them all.
 */
final readonly class AccountSizes
{
    /**
     * @param list<AccountSize> $sizes
     */
    public function __construct(private array $sizes)
    {
        if ([] === $sizes) {
            throw new \InvalidArgumentException('No account to measure.');
        }
    }

    public function count(): int
    {
        return count($this->sizes);
    }

    public function largest(): AccountSize
    {
        return array_reduce($this->sizes, static fn (AccountSize $largest, AccountSize $size): AccountSize => $size->followUps > $largest->followUps ? $size : $largest, $this->sizes[0]);
    }

    public function medianOrganizations(): float
    {
        return self::median($this->organizations());
    }

    public function medianFollowUps(): float
    {
        return self::median($this->followUps());
    }

    public function totalOrganizations(): int
    {
        return array_sum($this->organizations());
    }

    public function totalFollowUps(): int
    {
        return array_sum($this->followUps());
    }

    /**
     * @return list<int>
     */
    private function organizations(): array
    {
        return array_map(static fn (AccountSize $size): int => $size->organizations, $this->sizes);
    }

    /**
     * @return list<int>
     */
    private function followUps(): array
    {
        return array_map(static fn (AccountSize $size): int => $size->followUps, $this->sizes);
    }

    /**
     * @param list<int> $counts
     */
    private static function median(array $counts): float
    {
        sort($counts);
        $middle = intdiv(count($counts), 2);

        return 0 === count($counts) % 2 ? ($counts[$middle - 1] + $counts[$middle]) / 2 : (float) $counts[$middle];
    }
}
