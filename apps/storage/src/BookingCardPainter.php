<?php

declare(strict_types=1);

namespace App;

/**
 * Paints a booking link's preview card, 1200 × 630 px, on the ink of the public booking page
 * (docs/architecture/design-system.md, "Booking card"). Nothing important comes closer than 64 px to the edges.
 * The host's picture sits in a gold ring, or their initials when they have none. The account's logo sits at the top,
 * or Prospecter's when the account has none. A long name runs on two lines, smaller if it must.
 */
final readonly class BookingCardPainter
{
    private const int WIDTH = 1200;
    private const int HEIGHT = 630;
    private const int LEFT = 80;
    private const int TOP = 68;
    private const int BOTTOM = 566;
    private const int RIGHT = 1136;
    private const int RIGHT_COLUMN = 360;
    private const int PICTURE = 168;
    private const int RING = 5;
    private const int PICTURE_GAP = 36;
    private const int LOGO_HEIGHT = 56;
    private const int LOGO_MAX_WIDTH = 320;
    private const int LOGO_PADDING = 8;
    private const int NAME_SIZE = 64;
    private const int SMALLEST_NAME_SIZE = 40;
    private const int NAME_LINES = 2;
    private const float NAME_LINE_HEIGHT = 1.02;
    private const float LINE_HEIGHT = 1.2;
    private const int TEXT_GAP = 12;
    private const string ELLIPSIS = '…';
    private const float ASCENDER = 0.97;
    private const float DESCENDER = 0.24;

    private const string INK = '#07141B';
    private const string WHITE = '#FFFFFF';
    private const string TEXT = '#F2F5F7';
    private const string MUTED = '#9FB3BF';
    private const string SOFT = '#C9D5DC';
    private const string GOLD = '#F5B32E';
    private const string DARK_GOLD = '#3B2F14';
    private const string PETROL = '#0E7C84';
    private const string DEEP = '#12303B';

    private const string INVITATION = 'PRENDRE RENDEZ-VOUS AVEC';
    private const string ACTION = 'Choisir un créneau →';
    /**
     * The slots' pattern, row by row: a decoration, never the host's real slots.
     */
    private const array SLOTS = [
        [self::DEEP, self::PETROL, self::DEEP, self::PETROL, self::DEEP],
        [self::PETROL, self::DEEP, self::GOLD, self::DEEP, self::PETROL],
        [self::DEEP, self::PETROL, self::DEEP, self::DEEP, self::PETROL],
    ];
    private const int SLOTS_WIDTH = 260;
    private const int SLOT_HEIGHT = 40;
    private const int SLOT_GAP = 10;
    private const int SLOT_RADIUS = 10;

    public function __construct(private string $fonts)
    {
    }

    public function paint(BookingCard $card, ?\GdImage $picture, ?\GdImage $logo): string
    {
        $canvas = new Canvas(self::WIDTH, self::HEIGHT, self::INK);
        $this->paintBrand($canvas, $logo);
        $this->paintHost($canvas, $card, $picture);
        $this->paintMeeting($canvas, $card);
        $this->paintInvitation($canvas);

        return $canvas->png();
    }

    private function paintBrand(Canvas $canvas, ?\GdImage $logo): void
    {
        if (null === $logo) {
            $this->paintProspecter($canvas);

            return;
        }
        $inner = self::LOGO_HEIGHT - 2 * self::LOGO_PADDING;
        $width = min(self::LOGO_MAX_WIDTH, imagesx($logo) * $inner / imagesy($logo)) + 2 * self::LOGO_PADDING;
        $canvas->roundedRectangle(self::LEFT, self::TOP, $width, self::LOGO_HEIGHT, 12, self::WHITE);
        $canvas->fit($logo, self::LEFT + self::LOGO_PADDING, self::TOP + self::LOGO_PADDING, $width - 2 * self::LOGO_PADDING, $inner);
    }

    /**
     * Prospecter's logo (the front's public/favicon.svg, drawn on a 64 unit tile) and its name.
     */
    private function paintProspecter(Canvas $canvas): void
    {
        $unit = 52 / 64;
        $at = static fn (float $x, float $y): array => [self::LEFT + $x * $unit, self::TOP + 2 + $y * $unit];
        $vein = [$at(12.5, 47), $at(27, 20), $at(34.5, 30), $at(41, 24.5), $at(51.5, 47)];
        $canvas->roundedRectangle(self::LEFT, self::TOP + 2, 64 * $unit, 64 * $unit, 14 * $unit, self::PETROL);
        $canvas->polygon($vein, self::WHITE, 0.18);
        $canvas->polyline($vein, 3.8 * $unit, self::WHITE);
        [$nuggetX, $nuggetY] = $at(46, 16.5);
        $canvas->disc($nuggetX, $nuggetY, 5.5 * $unit, self::GOLD);
        $canvas->text('Prospecter', self::LEFT + 52 + 14, self::TOP + 38, $this->font('Inter-Bold', 28), self::WHITE);
    }

    private function paintHost(Canvas $canvas, BookingCard $card, ?\GdImage $picture): void
    {
        $nameFont = $this->nameFontFor($canvas, $card->name);
        $nameLines = $this->linesOf($canvas, $card->name, $nameFont);
        $textHeight = self::LINE_HEIGHT * 22 + self::TEXT_GAP + count($nameLines) * self::NAME_LINE_HEIGHT * $nameFont->size + self::TEXT_GAP + self::LINE_HEIGHT * 24;
        $height = max(self::PICTURE, $textHeight);
        $top = (self::TOP + self::LOGO_HEIGHT + self::BOTTOM - 50 - $height) / 2;

        $this->paintPicture($canvas, $card, $picture, $top + ($height - self::PICTURE) / 2);
        $this->paintIdentity($canvas, $card, $nameLines, $nameFont, $top + ($height - $textHeight) / 2);
    }

    private function paintPicture(Canvas $canvas, BookingCard $card, ?\GdImage $picture, float $top): void
    {
        $radius = self::PICTURE / 2;
        $canvas->disc(self::LEFT + $radius, $top + $radius, $radius, self::GOLD);
        if (null !== $picture) {
            $canvas->round($picture, self::LEFT + self::RING, $top + self::RING, self::PICTURE - 2 * self::RING);

            return;
        }
        $canvas->disc(self::LEFT + $radius, $top + $radius, $radius - self::RING, self::DARK_GOLD);
        $initials = $this->font('Inter-Bold', 60);
        $canvas->text($card->initials, self::LEFT + $radius - $canvas->widthOf($card->initials, $initials) / 2, $top + $radius + 22, $initials, self::GOLD);
    }

    /**
     * @param list<string> $nameLines
     */
    private function paintIdentity(Canvas $canvas, BookingCard $card, array $nameLines, Font $nameFont, float $top): void
    {
        $x = self::LEFT + self::PICTURE + self::PICTURE_GAP;
        $invitation = $this->font('Inter-SemiBold', 22, 0.12);
        $canvas->text(self::INVITATION, $x, $top + self::baselineIn($invitation, self::LINE_HEIGHT), $invitation, self::GOLD);

        $lineTop = $top + self::LINE_HEIGHT * $invitation->size + self::TEXT_GAP;
        foreach ($nameLines as $line) {
            $canvas->text($line, $x, $lineTop + self::baselineIn($nameFont, self::NAME_LINE_HEIGHT), $nameFont, self::TEXT);
            $lineTop += self::NAME_LINE_HEIGHT * $nameFont->size;
        }

        $organizationFont = $this->font('Inter-SemiBold', 24, 0.08);
        $organization = $this->cut($canvas, mb_strtoupper($card->organization), $organizationFont);
        $canvas->text($organization, $x, $lineTop + self::TEXT_GAP + self::baselineIn($organizationFont, self::LINE_HEIGHT), $organizationFont, self::MUTED);
    }

    /**
     * Where the baseline falls in a line of the font, from the line's top, as a browser centres Inter's ascender and
     * descender in the line.
     */
    private static function baselineIn(Font $font, float $lineHeight): float
    {
        return ($lineHeight - self::ASCENDER - self::DESCENDER) * $font->size / 2 + self::ASCENDER * $font->size;
    }

    private function paintMeeting(Canvas $canvas, BookingCard $card): void
    {
        $pillFont = $this->font('Inter-SemiBold', 24);
        $pillWidth = $canvas->widthOf($card->duration, $pillFont) + 40;
        $pillTop = self::BOTTOM - 50;
        $canvas->roundedRectangle(self::LEFT, $pillTop, $pillWidth, 50, 25, self::DEEP);
        $canvas->text($card->duration, self::LEFT + 20, $pillTop + 34, $pillFont, self::TEXT);

        $channelsFont = $this->font('Inter-SemiBold', 24);
        $channels = $this->cut($canvas, $card->channels, $channelsFont, self::WIDTH - self::RIGHT_COLUMN - self::LEFT - $pillWidth - 14);
        $canvas->text($channels, self::LEFT + $pillWidth + 14, $pillTop + 34, $channelsFont, self::SOFT);
    }

    /**
     * The slots' pattern above the gold button, both against the right margin.
     */
    private function paintInvitation(Canvas $canvas): void
    {
        $actionFont = $this->font('Inter-Bold', 26);
        $buttonWidth = $canvas->widthOf(self::ACTION, $actionFont) + 56;
        $buttonTop = self::BOTTOM - 68;
        $canvas->roundedRectangle(self::RIGHT - $buttonWidth, $buttonTop, $buttonWidth, 68, 14, self::GOLD);
        $canvas->text(self::ACTION, self::RIGHT - $buttonWidth + 28, $buttonTop + 44, $actionFont, self::INK);

        $slotWidth = (self::SLOTS_WIDTH - 4 * self::SLOT_GAP) / 5;
        $top = $buttonTop - 28 - count(self::SLOTS) * (self::SLOT_HEIGHT + self::SLOT_GAP) + self::SLOT_GAP;
        foreach (self::SLOTS as $row => $colors) {
            foreach ($colors as $column => $color) {
                $canvas->roundedRectangle(self::RIGHT - self::SLOTS_WIDTH + $column * ($slotWidth + self::SLOT_GAP), $top + $row * (self::SLOT_HEIGHT + self::SLOT_GAP), $slotWidth, self::SLOT_HEIGHT, self::SLOT_RADIUS, $color);
            }
        }
    }

    /**
     * The largest size, from 64 px down to 40 px, at which the name holds on two lines.
     */
    private function nameFontFor(Canvas $canvas, string $name): Font
    {
        for ($size = self::NAME_SIZE; $size > self::SMALLEST_NAME_SIZE; $size -= 4) {
            $font = $this->font('InterDisplay-Bold', $size, -0.03);
            if ($this->holds($canvas, $name, $font)) {
                return $font;
            }
        }

        return $this->font('InterDisplay-Bold', self::SMALLEST_NAME_SIZE, -0.03);
    }

    private function holds(Canvas $canvas, string $name, Font $font): bool
    {
        $words = preg_split('/\s+/u', trim($name)) ?: [];
        $lines = $this->wrapped($canvas, $words, $font);

        return count($lines) <= self::NAME_LINES && array_all($lines, fn (string $line): bool => $canvas->widthOf($line, $font) <= $this->textWidth());
    }

    /**
     * @return list<string> the name on two lines at most, the second cut when the name is longer still
     */
    private function linesOf(Canvas $canvas, string $name, Font $font): array
    {
        $lines = $this->wrapped($canvas, preg_split('/\s+/u', trim($name)) ?: [], $font);
        $kept = array_slice($lines, 0, self::NAME_LINES - 1);
        $rest = implode(' ', array_slice($lines, self::NAME_LINES - 1));

        return array_map(fn (string $line): string => $this->cut($canvas, $line, $font), '' === $rest ? $kept : [...$kept, $rest]);
    }

    /**
     * @param list<string> $words
     *
     * @return list<string>
     */
    private function wrapped(Canvas $canvas, array $words, Font $font): array
    {
        $lines = [];
        $line = '';
        foreach ($words as $word) {
            $longer = '' === $line ? $word : $line.' '.$word;
            if ('' !== $line && $canvas->widthOf($longer, $font) > $this->textWidth()) {
                $lines[] = $line;
                $longer = $word;
            }
            $line = $longer;
        }

        return '' === $line ? $lines : [...$lines, $line];
    }

    private function cut(Canvas $canvas, string $text, Font $font, ?float $width = null): string
    {
        $width ??= $this->textWidth();
        if ($canvas->widthOf($text, $font) <= $width) {
            return $text;
        }
        $cut = $text;
        while ('' !== $cut && $canvas->widthOf($cut.self::ELLIPSIS, $font) > $width) {
            $cut = mb_substr($cut, 0, -1);
        }

        return rtrim($cut).self::ELLIPSIS;
    }

    private function textWidth(): float
    {
        return self::WIDTH - self::RIGHT_COLUMN - self::LEFT - self::PICTURE - self::PICTURE_GAP;
    }

    /**
     * @param float $tracking the spacing after each letter, in ems
     */
    private function font(string $name, float $size, float $tracking = 0.0): Font
    {
        return new Font(sprintf('%s/%s.ttf', $this->fonts, $name), $size, $tracking * $size);
    }
}
