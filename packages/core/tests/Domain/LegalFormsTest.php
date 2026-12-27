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
        yield 'liberal profession holding SCA' => ['5370', 'SPFPL'];
        yield 'liberal profession holding SARL' => ['5470', 'SPFPL'];
        yield 'liberal profession holding SA with a board of directors' => ['5570', 'SPFPL'];
        yield 'liberal profession holding SA with a supervisory board' => ['5670', 'SPFPL'];
        yield 'liberal profession holding SAS' => ['5770', 'SPFPL'];
        yield 'real estate SARL for trade and industry' => ['5422', 'SICOMI'];
        yield 'real estate SA for trade and industry with a board of directors' => ['5522', 'SICOMI'];
        yield 'real estate SA for trade and industry with a supervisory board' => ['5622', 'SICOMI'];
        yield 'rural land SARL' => ['5430', 'SAFER'];
        yield 'rural land SA with a board of directors' => ['5530', 'SAFER'];
        yield 'rural land SA with a supervisory board' => ['5630', 'SAFER'];
        yield 'mixed agricultural interest SARL' => ['5431', 'SMIA'];
        yield 'mixed agricultural interest SA with a board of directors' => ['5531', 'SMIA'];
        yield 'mixed agricultural interest SA with a supervisory board' => ['5631', 'SMIA'];
        yield 'collective agricultural interest SARL' => ['5432', 'SICA'];
        yield 'collective agricultural interest SA with a board of directors' => ['5532', 'SICA'];
        yield 'collective agricultural interest SA with a supervisory board' => ['5632', 'SICA'];
        yield 'collective agricultural interest civil company' => ['6532', 'SICA'];
        yield 'free partnership' => ['5310', 'SLP'];
        yield 'multipurpose intermunicipal syndicate' => ['7345', 'SIVOM'];
        yield 'single-purpose intermunicipal syndicate' => ['7353', 'SIVU'];
        yield 'rural territorial balance hub' => ['7357', 'PETR'];
        yield 'intermunicipal social action centre' => ['7367', 'CIAS'];
        yield 'public social housing office' => ['7371', 'OPHLM'];
        yield 'departmental fire and rescue service' => ['7372', 'SDIS'];
        yield 'public interest grouping' => ['7410', 'GIP'];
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

    public function testACategorysAcronymIsAnAcronym(): void
    {
        $this->assertContains('SE', LegalForms::acronyms());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function familiesForms(): iterable
    {
        yield 'SA' => ['SA'];
        yield 'SARL' => ['SARL'];
        yield 'SNC' => ['SNC'];
    }

    #[DataProvider('familiesForms')]
    public function testAFamilysFormIsAnAcronym(string $form): void
    {
        $this->assertContains($form, LegalForms::acronyms());
    }

    public function testAnAssociationIsNoAcronym(): void
    {
        $this->assertNotContains('association', LegalForms::acronyms());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function acronymsWithoutACategory(): iterable
    {
        yield 'single-member SARL' => ['SARLU'];
        yield 'single-member SELAS' => ['SELASU'];
        yield 'limited liability sole trader' => ['EIRL'];
        yield 'local public company' => ['SPL'];
    }

    #[DataProvider('acronymsWithoutACategory')]
    public function testAnAcronymWithoutACategoryOfItsOwnIsAnAcronym(string $acronym): void
    {
        $this->assertContains($acronym, LegalForms::acronyms());
    }
}
