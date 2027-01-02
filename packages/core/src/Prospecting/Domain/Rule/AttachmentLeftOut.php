<?php

declare(strict_types=1);

namespace Prospecter\Core\Prospecting\Domain\Rule;

use Prospecter\Core\SharedKernel\Domain\Language\Language;

/** The exchange's text names the file, in its member's language, so that the member opens it in Gmail (ADR 0182). */
final readonly class AttachmentLeftOut
{
    private const int KILOBYTE = 1024;
    private const int MEGABYTE = 1024 * self::KILOBYTE;
    private const array WORDS = [
        'fr' => ['mention' => 'Pièce jointe non importée : %s (%s), à ouvrir dans Gmail', 'underAKilobyte' => 'moins de 1 Ko', 'kilobytes' => '%d Ko', 'megabytes' => '%d Mo'],
        'en' => ['mention' => 'Attachment not imported: %s (%s). Open it in Gmail', 'underAKilobyte' => 'less than 1 KB', 'kilobytes' => '%d KB', 'megabytes' => '%d MB'],
    ];

    public static function mention(string $name, int $size, Language $language): string
    {
        $words = self::WORDS[$language->code()];

        return sprintf($words['mention'], $name, self::sizeOf($size, $words));
    }

    /**
     * @param array{underAKilobyte: string, kilobytes: string, megabytes: string} $words
     */
    private static function sizeOf(int $bytes, array $words): string
    {
        return match (true) {
            $bytes < self::KILOBYTE => $words['underAKilobyte'],
            $bytes < self::MEGABYTE => sprintf($words['kilobytes'], round($bytes / self::KILOBYTE)),
            default => sprintf($words['megabytes'], round($bytes / self::MEGABYTE)),
        };
    }
}
