<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Rule;

/**
 * The short legal form (SA, SARL…) of a legal category, as INSEE codes it in four digits (`nature juridique`).
 */
final class LegalForms
{
    /** The forms of single categories. They win over their family's. */
    private const array OF_CATEGORIES = ['1000' => 'EI', '5498' => 'EURL', '5710' => 'SAS', '5720' => 'SASU', '6540' => 'SCI'];
    /** The forms of whole families of categories, by their first two digits. */
    private const array OF_FAMILIES = ['52' => 'SNC', '54' => 'SARL', '55' => 'SA', '56' => 'SA', '92' => 'association'];

    #[\NoDiscard]
    public static function shortFormOf(?string $category): ?string
    {
        $category = (string) $category;

        return self::OF_CATEGORIES[$category] ?? self::OF_FAMILIES[substr($category, 0, 2)] ?? null;
    }
}
