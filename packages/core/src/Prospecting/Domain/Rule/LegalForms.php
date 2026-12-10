<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Rule;

/**
 * The short legal form (SA, SARL…) of a legal category, as INSEE codes it in four digits (`nature juridique`).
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
        'SELCA' => ['5385'],
        'SEM' => ['5415', '5515', '5615'],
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
    ];
    /** The forms of whole families of categories, by their first two digits. */
    private const array OF_FAMILIES = ['52' => 'SNC', '54' => 'SARL', '55' => 'SA', '56' => 'SA', '92' => 'association'];

    #[\NoDiscard]
    public static function shortFormOf(?string $category): ?string
    {
        $category = (string) $category;

        return self::acronymOf($category) ?? self::OF_FAMILIES[substr($category, 0, 2)] ?? null;
    }

    private static function acronymOf(string $category): ?string
    {
        return array_find_key(self::OF_CATEGORIES, static fn (array $categories): bool => in_array($category, $categories, true));
    }
}
