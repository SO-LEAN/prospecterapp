<?php

declare(strict_types=1);

namespace Tests\Core\Domain;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Prospecter\Core\Prospecting\Domain\Rule\AttachmentLeftOut;
use Prospecter\Core\SharedKernel\Domain\Language\Language;

class AttachmentLeftOutTest extends TestCase
{
    private const int KILOBYTE = 1024;
    private const int MEGABYTE = 1024 * self::KILOBYTE;

    public function testAFileOfMegabytesIsToldInMegabytes(): void
    {
        $this->assertSame('Pièce jointe non importée : video.mp4 (25 Mo), à ouvrir dans Gmail', AttachmentLeftOut::mention('video.mp4', 25 * self::MEGABYTE, Language::French));
    }

    public function testAFileUnderAMegabyteIsToldInKilobytes(): void
    {
        $this->assertSame('Pièce jointe non importée : devis.pdf (300 Ko), à ouvrir dans Gmail', AttachmentLeftOut::mention('devis.pdf', 300 * self::KILOBYTE, Language::French));
    }

    public function testAFileUnderAKilobyteIsToldUnderAKilobyte(): void
    {
        $this->assertSame('Pièce jointe non importée : note.txt (moins de 1 Ko), à ouvrir dans Gmail', AttachmentLeftOut::mention('note.txt', 17, Language::French));
    }

    public function testAFileOfMegabytesIsToldInEnglish(): void
    {
        $this->assertSame('Attachment not imported: video.mp4 (25 MB). Open it in Gmail', AttachmentLeftOut::mention('video.mp4', 25 * self::MEGABYTE, Language::English));
    }

    public function testAFileUnderAMegabyteIsToldInEnglishKilobytes(): void
    {
        $this->assertSame('Attachment not imported: quote.pdf (300 KB). Open it in Gmail', AttachmentLeftOut::mention('quote.pdf', 300 * self::KILOBYTE, Language::English));
    }

    public function testAFileUnderAKilobyteIsToldInEnglishUnderAKilobyte(): void
    {
        $this->assertSame('Attachment not imported: note.txt (less than 1 KB). Open it in Gmail', AttachmentLeftOut::mention('note.txt', 17, Language::English));
    }

    /**
     * @return iterable<string, array{int, string}>
     */
    public static function sizesAtTheirLimitOrRounded(): iterable
    {
        yield 'a kilobyte exactly' => [self::KILOBYTE, '1 KB'];
        yield 'a megabyte exactly' => [self::MEGABYTE, '1 MB'];
        yield 'kilobytes rounded up' => [(int) (1.6 * self::KILOBYTE), '2 KB'];
        yield 'kilobytes rounded down' => [(int) (1.4 * self::KILOBYTE), '1 KB'];
        yield 'megabytes rounded up' => [(int) (1.6 * self::MEGABYTE), '2 MB'];
        yield 'megabytes rounded down' => [(int) (1.4 * self::MEGABYTE), '1 MB'];
    }

    #[DataProvider('sizesAtTheirLimitOrRounded')]
    public function testASizeIsToldInTheUnitItReachesRoundedToTheNearest(int $bytes, string $told): void
    {
        $this->assertSame(sprintf('Attachment not imported: file.bin (%s). Open it in Gmail', $told), AttachmentLeftOut::mention('file.bin', $bytes, Language::English));
    }
}
