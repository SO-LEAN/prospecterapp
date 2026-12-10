<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Rule;

/**
 * The legal forms' acronyms (SA, SARL…), and the short form of a legal category, as INSEE codes it in four digits
 * (`nature juridique`).
 */
final class LegalForms
{
    /**
     * The usual acronyms and the categories each one names. They win over their family's form.
     *
     * @var array<string, list<string>>
     */
    private const array OF_CATEGORIES = [
        'EI' => ['1000'],
        'EPIC' => ['4110', '4120', '4140'],
        'SCS' => ['5306', '5307'],
        'SCA' => ['5308', '5309'],
        'SLP' => ['5310'],
        'SPFPL' => ['5370', '5470', '5570', '5670', '5770'],
        'SELCA' => ['5385'],
        'SEM' => ['5415', '5515', '5615'],
        'SICOMI' => ['5422', '5522', '5622'],
        'SAFER' => ['5430', '5530', '5630'],
        'SMIA' => ['5431', '5531', '5631'],
        'SICA' => ['5432', '5532', '5632', '6532'],
        'SCOP' => ['5458', '5558', '5658'],
        'SELARL' => ['5485'],
        'EURL' => ['5498'],
        'SELAFA' => ['5585', '5685'],
        'SAS' => ['5710'],
        'SASU' => ['5720'],
        'SELAS' => ['5785'],
        'SE' => ['5800'],
        'GEIE' => ['6210'],
        'GIE' => ['6220'],
        'CUMA' => ['6316'],
        'SCPI' => ['6521'],
        'GAEC' => ['6533'],
        'GFA' => ['6534'],
        'SCI' => ['6540'],
        'SCCV' => ['6541'],
        'SCP' => ['6561', '6562', '6563', '6564', '6565', '6566', '6567', '6568', '6569', '6571', '6572', '6573', '6574', '6575', '6576', '6577', '6578', '6585'],
        'SCM' => ['6589'],
        'SCEA' => ['6597'],
        'EARL' => ['6598'],
        'SIVOM' => ['7345'],
        'SIVU' => ['7353'],
        'PETR' => ['7357'],
        'CIAS' => ['7367'],
        'OPHLM' => ['7371'],
        'SDIS' => ['7372'],
        'GIP' => ['7410'],
    ];
    /** Acronyms that companies write in their names, but that name no INSEE category of their own. */
    private const array WITHOUT_A_CATEGORY = ['SARLU', 'SELASU', 'EIRL', 'SPL'];
    /** A declared association's form, a word rather than an acronym. */
    private const string ASSOCIATION = 'association';
    /** The forms of whole families of categories, by their first two digits. */
    private const array OF_FAMILIES = ['52' => 'SNC', '54' => 'SARL', '55' => 'SA', '56' => 'SA', '92' => self::ASSOCIATION];

    #[\NoDiscard]
    public static function shortFormOf(?string $category): ?string
    {
        $category = (string) $category;

        return self::acronymOf($category) ?? self::OF_FAMILIES[substr($category, 0, 2)] ?? null;
    }

    /**
     * Every legal form's acronym, with or without an INSEE category of its own.
     *
     * @return list<string>
     */
    #[\NoDiscard]
    public static function acronyms(): array
    {
        return [...array_keys(self::OF_CATEGORIES), ...self::familiesAcronyms(), ...self::WITHOUT_A_CATEGORY];
    }

    /**
     * @return list<string>
     */
    private static function familiesAcronyms(): array
    {
        return array_values(array_diff(array_unique(self::OF_FAMILIES), [self::ASSOCIATION]));
    }

    private static function acronymOf(string $category): ?string
    {
        return array_find_key(self::OF_CATEGORIES, static fn (array $categories): bool => in_array($category, $categories, true));
    }
}
