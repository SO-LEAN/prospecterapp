<?php

declare(strict_types=1);

namespace App;

/**
 * A picture painted with GD, in CSS pixels. GD smooths neither shapes nor pictures' edges, so the canvas paints at
 * twice the size and shrinks the result. Its text is TrueType: Imagick's ImageMagick has no FreeType to write it.
 */
final readonly class Canvas
{
    private const int SCALE = 2;
    /**
     * FreeType sizes a font in points, at 96 dots per inch: three quarters of a pixel.
     */
    private const float POINTS_PER_PIXEL = 0.75;
    private const int OPAQUE = 0;
    private const int TRANSPARENT = 127;
    /**
     * FreeType measures ink only: a letter written after a text measures how far the pen moved over it.
     */
    private const string MEASURE = 'H';

    private \GdImage $image;

    public function __construct(public int $width, public int $height, string $background)
    {
        $this->image = self::blank($width * self::SCALE, $height * self::SCALE);
        $this->rectangle(0, 0, $width, $height, $background);
    }

    public function rectangle(float $x, float $y, float $width, float $height, string $color): void
    {
        imagefilledrectangle($this->image, $this->scaled($x), $this->scaled($y), $this->scaled($x + $width) - 1, $this->scaled($y + $height) - 1, $this->color($color));
    }

    public function roundedRectangle(float $x, float $y, float $width, float $height, float $radius, string $color): void
    {
        $radius = min($radius, $width / 2, $height / 2);
        $this->rectangle($x + $radius, $y, $width - 2 * $radius, $height, $color);
        $this->rectangle($x, $y + $radius, $width, $height - 2 * $radius, $color);
        foreach ([[$x + $radius, $y + $radius], [$x + $width - $radius, $y + $radius], [$x + $radius, $y + $height - $radius], [$x + $width - $radius, $y + $height - $radius]] as [$centerX, $centerY]) {
            $this->disc($centerX, $centerY, $radius, $color);
        }
    }

    public function disc(float $centerX, float $centerY, float $radius, string $color, float $opacity = 1.0): void
    {
        imagefilledellipse($this->image, $this->scaled($centerX), $this->scaled($centerY), $this->scaled(2 * $radius), $this->scaled(2 * $radius), $this->color($color, $opacity));
    }

    /**
     * @param list<array{float, float}> $points
     */
    public function polygon(array $points, string $color, float $opacity = 1.0): void
    {
        imagefilledpolygon($this->image, array_merge(...array_map(fn (array $point): array => [$this->scaled($point[0]), $this->scaled($point[1])], $points)), $this->color($color, $opacity));
    }

    /**
     * A line through the points, its joins and ends rounded.
     *
     * @param list<array{float, float}> $points
     */
    public function polyline(array $points, float $thickness, string $color): void
    {
        imagesetthickness($this->image, $this->scaled($thickness));
        foreach (array_slice($points, 1) as $index => [$x, $y]) {
            [$fromX, $fromY] = $points[$index];
            imageline($this->image, $this->scaled($fromX), $this->scaled($fromY), $this->scaled($x), $this->scaled($y), $this->color($color));
        }
        imagesetthickness($this->image, 1);
        foreach ($points as [$x, $y]) {
            $this->disc($x, $y, $thickness / 2, $color);
        }
    }

    /**
     * Writes a line of text from its baseline's left end, with the font's spacing after each letter.
     */
    public function text(string $text, float $x, float $baseline, Font $font, string $color): void
    {
        foreach ($this->piecesOf($text, $font) as [$piece, $offset]) {
            imagettftext($this->image, $this->points($font->size), 0, $this->scaled($x + $offset), $this->scaled($baseline), $this->color($color), $font->file, self::encoded($piece));
        }
    }

    public function widthOf(string $text, Font $font): float
    {
        return $this->advanceOf($text, $font) + $font->spacing * max(0, mb_strlen($text) - 1);
    }

    /**
     * Draws the picture to fill the square, cut to a circle.
     */
    public function round(\GdImage $picture, float $x, float $y, float $diameter): void
    {
        $side = $this->scaled($diameter);
        $square = $this->squareOf($picture, $side);
        $radius = $side / 2;
        for ($row = 0; $row < $side; ++$row) {
            for ($column = 0; $column < $side; ++$column) {
                if (($column - $radius + 0.5) ** 2 + ($row - $radius + 0.5) ** 2 <= $radius ** 2) {
                    imagesetpixel($this->image, $this->scaled($x) + $column, $this->scaled($y) + $row, (int) imagecolorat($square, $column, $row));
                }
            }
        }
    }

    /**
     * Draws the picture as large as the box holds, centred vertically, from the box's left side.
     *
     * @return float the drawn width
     */
    public function fit(\GdImage $picture, float $x, float $y, float $maxWidth, float $height): float
    {
        $ratio = min($maxWidth / imagesx($picture), $height / imagesy($picture));
        $width = imagesx($picture) * $ratio;
        $drawnHeight = imagesy($picture) * $ratio;
        imagecopyresampled($this->image, $picture, $this->scaled($x), $this->scaled($y + ($height - $drawnHeight) / 2), 0, 0, $this->scaled($width), $this->scaled($drawnHeight), imagesx($picture), imagesy($picture));

        return $width;
    }

    public function png(): string
    {
        $card = self::blank($this->width, $this->height);
        imagecopyresampled($card, $this->image, 0, 0, 0, 0, $this->width, $this->height, imagesx($this->image), imagesy($this->image));
        ob_start();
        imagepng($card);

        return (string) ob_get_clean();
    }

    /**
     * Without spacing, the text is written at once, kerned by FreeType. With spacing, each letter is written alone.
     *
     * @return list<array{string, float}> each piece, with its distance from the text's start
     */
    private function piecesOf(string $text, Font $font): array
    {
        if (0.0 === $font->spacing) {
            return [[$text, 0.0]];
        }
        $letters = mb_str_split($text);

        return array_map(fn (string $letter, int $index): array => [$letter, $this->advanceOf(implode('', array_slice($letters, 0, $index)), $font) + $index * $font->spacing], $letters, array_keys($letters));
    }

    private function advanceOf(string $text, Font $font): float
    {
        return $this->inkRightOf($text.self::MEASURE, $font) - $this->inkRightOf(self::MEASURE, $font);
    }

    private function inkRightOf(string $text, Font $font): float
    {
        $box = imagettfbbox($this->points($font->size), 0, $font->file, self::encoded($text)) ?: throw new \RuntimeException(sprintf('FreeType could not measure "%s"', $text));

        return Typed::int($box[2]) / self::SCALE;
    }

    /**
     * GD reads some UTF-8 letters (an arrow) as Japanese Shift JIS, which it fails to convert. It reads a numeric
     * entity as the letter it names, so every letter outside ASCII, and the ampersand, goes as its entity.
     */
    private static function encoded(string $text): string
    {
        return mb_encode_numericentity(str_replace('&', '&#38;', $text), [0x80, 0x10FFFF, 0, 0x1FFFFF], 'UTF-8');
    }

    private function squareOf(\GdImage $picture, int $side): \GdImage
    {
        $crop = min(imagesx($picture), imagesy($picture));
        $square = self::blank($side, $side);
        imagecopyresampled($square, $picture, 0, 0, intdiv(imagesx($picture) - $crop, 2), intdiv(imagesy($picture) - $crop, 2), $side, $side, $crop, $crop);

        return $square;
    }

    private function points(float $pixels): float
    {
        return $pixels * self::SCALE * self::POINTS_PER_PIXEL;
    }

    private function scaled(float $pixels): int
    {
        return (int) round($pixels * self::SCALE);
    }

    private function color(string $hex, float $opacity = 1.0): int
    {
        [$red, $green, $blue] = array_map(self::channel(...), sscanf($hex, '#%02x%02x%02x') ?? [0, 0, 0]);
        $alpha = max(self::OPAQUE, min(self::TRANSPARENT, (int) round(self::TRANSPARENT - $opacity * (self::TRANSPARENT - self::OPAQUE))));

        return imagecolorallocatealpha($this->image, $red, $green, $blue, $alpha) ?: 0;
    }

    /**
     * @return int<0, 255>
     */
    private static function channel(mixed $value): int
    {
        return max(0, min(255, Typed::int($value)));
    }

    private static function blank(int $width, int $height): \GdImage
    {
        return imagecreatetruecolor(max(1, $width), max(1, $height)) ?: throw new \RuntimeException('GD could not make a picture');
    }
}
