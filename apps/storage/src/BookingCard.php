<?php

declare(strict_types=1);

namespace App;

/**
 * What a booking link's preview card shows, written by the API: the host's name and initials, their organization, the
 * slots' duration and the channels, and the addresses of their picture and of their account's logo in this storage.
 */
final readonly class BookingCard
{
    public function __construct(
        public string $name,
        public string $initials,
        public string $organization,
        public string $duration,
        public string $channels,
        public ?string $pictureUrl,
        public ?string $logoUrl,
    ) {
    }

    public static function fromJson(string $json): self
    {
        $card = Typed::array(json_decode($json, true));

        return new self(
            Typed::string($card['name'] ?? null),
            Typed::string($card['initials'] ?? null),
            Typed::string($card['organization'] ?? null),
            Typed::string($card['duration'] ?? null),
            Typed::string($card['channels'] ?? null),
            self::optional($card['pictureUrl'] ?? null),
            self::optional($card['logoUrl'] ?? null),
        );
    }

    private static function optional(mixed $url): ?string
    {
        return null === $url ? null : Typed::string($url);
    }
}
