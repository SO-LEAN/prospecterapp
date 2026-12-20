<?php

declare(strict_types=1);

namespace Tests\App\Consistency;

use App\Consistency\AccountSize;
use App\Consistency\AccountSizes;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

#[Group('unit')]
class AccountSizesTest extends TestCase
{
    public function testTheLargestAccountIsTheOneWithTheMostFollowUps(): void
    {
        $sizes = new AccountSizes([new AccountSize('initech', 9, 2), new AccountSize('acme', 5, 4), new AccountSize('globex', 1, 1)]);

        $this->assertEquals(new AccountSize('acme', 5, 4), $sizes->largest());
    }

    public function testTheMedianOfAnOddNumberOfAccountsIsTheMiddleOne(): void
    {
        $sizes = new AccountSizes([new AccountSize('initech', 9, 2), new AccountSize('acme', 5, 4), new AccountSize('globex', 1, 1)]);

        $this->assertSame([5.0, 2.0], [$sizes->medianOrganizations(), $sizes->medianFollowUps()]);
    }

    public function testTheMedianOfAnEvenNumberOfAccountsIsTheMeanOfTheTwoInTheMiddle(): void
    {
        $sizes = new AccountSizes([new AccountSize('initech', 9, 2), new AccountSize('acme', 4, 6), new AccountSize('globex', 1, 1), new AccountSize('umbrella', 7, 3)]);

        $this->assertSame([5.5, 2.5], [$sizes->medianOrganizations(), $sizes->medianFollowUps()]);
    }

    public function testTheTotalAddsUpEveryAccount(): void
    {
        $sizes = new AccountSizes([new AccountSize('initech', 9, 2), new AccountSize('acme', 5, 4), new AccountSize('globex', 1, 1)]);

        $this->assertSame([9 + 5 + 1, 2 + 4 + 1], [$sizes->totalOrganizations(), $sizes->totalFollowUps()]);
    }

    public function testNoAccountIsNothingToMeasure(): void
    {
        $this->expectExceptionObject(new \InvalidArgumentException('No account to measure.'));

        new AccountSizes([]);
    }
}
