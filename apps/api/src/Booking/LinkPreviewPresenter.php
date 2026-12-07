<?php

declare(strict_types=1);

namespace App\Booking;

use App\Booking\Resource\LinkPreviewResource;
use Prospecter\Core\Booking\Application\PublicLink\ConsultPublicBookingCard\ConsultPublicBookingCardOutput;
use Prospecter\Core\Booking\Application\PublicLink\PublicBookingCard;
use Prospecter\Core\Booking\Application\PublicLink\PublicHost;

/**
 * Presents a booking link to the link preview robots, in French, as a per-call object (ADR 0085). An open page shows
 * its host's card, painted by the storage. A link that offers nothing shows the site's card, as `index.html` does
 * (docs/architecture/design-system.md, "Site card"), and names nobody.
 */
final class LinkPreviewPresenter implements ConsultPublicBookingCardOutput
{
    private const string SITE_TITLE = 'Prospecter';
    private const string SITE_DESCRIPTION = 'Vos prospects, vos échanges et vos rendez-vous, au même endroit.';
    private const string SITE_CARD = '/site-card.png';
    private const string INVITATION = 'Prendre rendez-vous avec';
    private const string SEPARATOR = ' · ';
    /**
     * How the description names each channel, in the order it gives them.
     */
    private const array DESCRIBED_CHANNELS = ['videoCall' => 'en visio', 'call' => 'par téléphone'];
    /**
     * How the card names each channel, in the same order.
     */
    private const array CARD_CHANNELS = ['videoCall' => 'Visio', 'call' => 'Téléphone'];

    public private(set) LinkPreviewResource $resource;

    public function __construct(
        private readonly BookingCards $bookingCards,
        private readonly string $spaUrl,
        private readonly string $path,
    ) {
    }

    public function present(PublicBookingCard $card): void
    {
        $this->resource = null === $card->host ? $this->siteCard() : $this->hostCard($card, $card->host);
    }

    private function siteCard(): LinkPreviewResource
    {
        return new LinkPreviewResource(self::SITE_TITLE, self::SITE_DESCRIPTION, $this->spaUrl.$this->path, $this->spaUrl.self::SITE_CARD, sprintf('%s : %s', self::SITE_TITLE, lcfirst(self::SITE_DESCRIPTION)));
    }

    private function hostCard(PublicBookingCard $card, PublicHost $host): LinkPreviewResource
    {
        $name = trim(sprintf('%s %s', $host->firstName, $host->lastName));
        $title = sprintf('%s %s%s%s', self::INVITATION, $name, self::SEPARATOR, $host->organization);
        $duration = sprintf('%d min', $card->slotMinutes);
        $description = sprintf('%s, %s', $duration, self::inWords(self::wordsOf($card->channels, self::DESCRIBED_CHANNELS)));
        $picture = $this->bookingCards->urlOf(new BookingCard($name, self::initialsOf($host), (string) $host->organization, $duration, implode(self::SEPARATOR, self::wordsOf($card->channels, self::CARD_CHANNELS)), $host->pictureUrl, $host->organizationLogoUrl));

        return new LinkPreviewResource($title, $description, $this->spaUrl.$this->path, $picture, sprintf('%s, %s', $title, $description));
    }

    /**
     * @param list<string>          $channels
     * @param array<string, string> $words    each channel's words
     *
     * @return list<string> the words of the channels offered, in the words' order
     */
    private static function wordsOf(array $channels, array $words): array
    {
        return array_values(array_filter($words, static fn (string $channel): bool => in_array($channel, $channels, true), \ARRAY_FILTER_USE_KEY));
    }

    /**
     * @param list<string> $words
     */
    private static function inWords(array $words): string
    {
        $last = array_pop($words);

        return [] === $words ? (string) $last : sprintf('%s ou %s', implode(', ', $words), $last);
    }

    private static function initialsOf(PublicHost $host): string
    {
        return mb_strtoupper(mb_substr((string) $host->firstName, 0, 1).mb_substr((string) $host->lastName, 0, 1));
    }
}
