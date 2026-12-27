<?php

declare(strict_types=1);

namespace Tests\Core\Domain;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Prospecter\Core\Prospecting\Domain\Model\CorporateNameKey;

class CorporateNameKeyTest extends TestCase
{
    /**
     * @return iterable<string, array{string}>
     */
    public static function legalForms(): iterable
    {
        yield 'SA' => ['SA'];
        yield 'SAS' => ['SAS'];
        yield 'SASU' => ['SASU'];
        yield 'SARL' => ['SARL'];
        yield 'SARLU' => ['SARLU'];
        yield 'EURL' => ['EURL'];
        yield 'SNC' => ['SNC'];
        yield 'SCI' => ['SCI'];
        yield 'SCOP' => ['SCOP'];
        yield 'SCA' => ['SCA'];
        yield 'SCS' => ['SCS'];
        yield 'SCP' => ['SCP'];
        yield 'SCM' => ['SCM'];
        yield 'SELARL' => ['SELARL'];
        yield 'SELAS' => ['SELAS'];
        yield 'SELASU' => ['SELASU'];
        yield 'SELAFA' => ['SELAFA'];
        yield 'GIE' => ['GIE'];
        yield 'EI' => ['EI'];
        yield 'EIRL' => ['EIRL'];
        yield 'SEM' => ['SEM'];
        yield 'SPL' => ['SPL'];
    }

    #[DataProvider('legalForms')]
    public function testALegalFormDoesNotCount(string $legalForm): void
    {
        $this->assertSame('acme', CorporateNameKey::of(sprintf('Acme %s', $legalForm))?->value);
    }
}
