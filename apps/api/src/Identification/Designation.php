<?php

declare(strict_types=1);

namespace App\Identification;

final readonly class Designation
{
    private function __construct(public ?string $retained, private bool $anotherOne)
    {
    }

    public static function byItsClues(): self
    {
        return new self(null, false);
    }

    public static function retained(string $id): self
    {
        return new self($id, false);
    }

    public static function anotherOne(): self
    {
        return new self(null, true);
    }

    public static function of(?string $retained, bool $anotherOne): self
    {
        return match (true) {
            null !== $retained => self::retained($retained),
            $anotherOne => self::anotherOne(),
            default => self::byItsClues(),
        };
    }

    public function isAnotherOne(): bool
    {
        return $this->anotherOne;
    }
}
