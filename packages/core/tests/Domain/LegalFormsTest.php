<?php

declare(strict_types=1);

namespace Tests\Core\Domain;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Prospecter\Core\Prospecting\Domain\Rule\LegalForms;

class LegalFormsTest extends TestCase
{
    public function testASocieteAnonymeIsAnSA(): void
    {
        $this->assertSame('SA', LegalForms::shortFormOf('5599'));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function usualCategories(): iterable
    {
        yield 'SA with a supervisory board' => ['5699', 'SA'];
        yield 'SARL' => ['5499', 'SARL'];
        yield 'SAS' => ['5710', 'SAS'];
        yield 'SASU' => ['5720', 'SASU'];
        yield 'SCI' => ['6540', 'SCI'];
        yield 'SNC' => ['5202', 'SNC'];
        yield 'declared association' => ['9220', 'association'];
        yield 'sole trader' => ['1000', 'EI'];
    }

    #[DataProvider('usualCategories')]
    public function testAUsualCategoryHasItsShortForm(string $category, string $form): void
    {
        $this->assertSame($form, LegalForms::shortFormOf($category));
    }

    public function testWithoutACategoryThereIsNoForm(): void
    {
        $this->assertNull(LegalForms::shortFormOf(null));
    }

    public function testACategoryWithoutAKnownShortFormHasNoForm(): void
    {
        $this->assertNull(LegalForms::shortFormOf('7210'));
    }

    public function testASingleMemberSarlIsAnEurl(): void
    {
        $this->assertSame('EURL', LegalForms::shortFormOf('5498'));
    }
}
