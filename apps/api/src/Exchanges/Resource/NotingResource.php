<?php

declare(strict_types=1);

namespace App\Exchanges\Resource;

final readonly class NotingResource
{
    public const string NOTED = 'noted';
    public const string ALREADY_NOTED = 'alreadyNoted';
    public const string ERASED_BEFORE = 'erasedBefore';

    private function __construct(
        public string $status,
        public ?ExchangeDetailResource $exchange = null,
        public ?AuthorResource $erasedBy = null,
        public ?string $erasedAt = null,
    ) {
    }

    public static function noted(ExchangeDetailResource $exchange): self
    {
        return new self(self::NOTED, $exchange);
    }

    /**
     * The exchange logged first is missing when it was logged at the same moment. The refused logging does not know it.
     */
    public static function alreadyNoted(?ExchangeDetailResource $notedFirst): self
    {
        return new self(self::ALREADY_NOTED, $notedFirst);
    }

    public static function erasedBefore(AuthorResource $by, string $at): self
    {
        return new self(self::ERASED_BEFORE, erasedBy: $by, erasedAt: $at);
    }
}
