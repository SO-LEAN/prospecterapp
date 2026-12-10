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
        yield 'European company' => ['5800', 'SE'];
        yield 'limited partnership' => ['5306', 'SCS'];
        yield 'cooperative limited partnership' => ['5307', 'SCS'];
        yield 'partnership limited by shares' => ['5308', 'SCA'];
        yield 'cooperative partnership limited by shares' => ['5309', 'SCA'];
        yield 'liberal profession SARL' => ['5485', 'SELARL'];
        yield 'liberal profession SA with a board of directors' => ['5585', 'SELAFA'];
        yield 'liberal profession SA with a supervisory board' => ['5685', 'SELAFA'];
        yield 'liberal profession SAS' => ['5785', 'SELAS'];
        yield 'liberal profession partnership limited by shares' => ['5385', 'SELCA'];
        yield 'workers cooperative SARL' => ['5458', 'SCOP'];
        yield 'workers cooperative SA with a board of directors' => ['5558', 'SCOP'];
        yield 'workers cooperative SA with a supervisory board' => ['5658', 'SCOP'];
        yield 'mixed economy SARL' => ['5415', 'SEM'];
        yield 'mixed economy SA with a board of directors' => ['5515', 'SEM'];
        yield 'mixed economy SA with a supervisory board' => ['5615', 'SEM'];
        yield 'economic interest grouping' => ['6220', 'GIE'];
        yield 'European economic interest grouping' => ['6210', 'GEIE'];
        yield 'professional partnership of lawyers' => ['6561', 'SCP'];
        yield 'professional partnership of lawyers at the councils' => ['6562', 'SCP'];
        yield 'professional partnership of appeal solicitors' => ['6563', 'SCP'];
        yield 'professional partnership of bailiffs' => ['6564', 'SCP'];
        yield 'professional partnership of notaries' => ['6565', 'SCP'];
        yield 'professional partnership of auctioneers' => ['6566', 'SCP'];
        yield 'professional partnership of commercial court clerks' => ['6567', 'SCP'];
        yield 'professional partnership of legal advisers' => ['6568', 'SCP'];
        yield 'professional partnership of statutory auditors' => ['6569', 'SCP'];
        yield 'professional partnership of doctors' => ['6571', 'SCP'];
        yield 'professional partnership of dentists' => ['6572', 'SCP'];
        yield 'professional partnership of nurses' => ['6573', 'SCP'];
        yield 'professional partnership of physiotherapists' => ['6574', 'SCP'];
        yield 'professional partnership of laboratory directors' => ['6575', 'SCP'];
        yield 'professional partnership of veterinarians' => ['6576', 'SCP'];
        yield 'professional partnership of surveyors' => ['6577', 'SCP'];
        yield 'professional partnership of architects' => ['6578', 'SCP'];
        yield 'other professional partnership' => ['6585', 'SCP'];
        yield 'civil company of means' => ['6589', 'SCM'];
        yield 'real estate investment company' => ['6521', 'SCPI'];
        yield 'civil company building for sale' => ['6541', 'SCCV'];
        yield 'joint farming grouping' => ['6533', 'GAEC'];
        yield 'limited liability farm' => ['6598', 'EARL'];
        yield 'civil farming company' => ['6597', 'SCEA'];
        yield 'agricultural land grouping' => ['6534', 'GFA'];
        yield 'farm equipment cooperative' => ['6316', 'CUMA'];
        yield 'national public industrial body with a public accountant' => ['4110', 'EPIC'];
        yield 'national public industrial body without a public accountant' => ['4120', 'EPIC'];
        yield 'local public industrial body' => ['4140', 'EPIC'];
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
