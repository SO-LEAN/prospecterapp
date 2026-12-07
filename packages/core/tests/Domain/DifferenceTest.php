<?php

declare(strict_types=1);

namespace Tests\Core\Domain;

use PHPUnit\Framework\TestCase;
use Prospecter\Core\Prospecting\Domain\Model\Difference;

class DifferenceTest extends TestCase
{
    public function testAFieldNothingFillsIsToAdd(): void
    {
        $this->assertSame(Difference::ToAdd, Difference::between(null, 'SA'));
    }

    public function testTheSameValueDiffersInNothing(): void
    {
        $this->assertSame(Difference::None, Difference::between('56208213000013', '56208213000013'));
    }

    public function testAValueThatDiffersOnlyByCaseAccentsOrSpacesIsTheSameToTheCase(): void
    {
        $this->assertSame(Difference::CaseOnly, Difference::between('Électricité  du Rhône', 'ELECTRICITE DU RHONE'));
    }

    public function testAnotherValueIsToReplace(): void
    {
        $this->assertSame(Difference::ToReplace, Difference::between('10 rue de Lyon 75012 Paris', '2 BOULEVARD DU GENERAL 75015 PARIS'));
    }
}
