<?php

declare(strict_types=1);

namespace App\Booking;

use App\Booking\Resource\LinkPreviewResource;
use Prospecter\Core\Booking\Application\PublicLink\PublicBookingCard;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

final readonly class LinkPreviewResourceFactory
{
    private const string SITE_TITLE = 'Prospecter';
    private const string SITE_DESCRIPTION = 'Vos prospects, vos échanges et vos rendez-vous, au même endroit.';
    private const string SITE_CARD = '/site-card.png';
    private const string INVITATION = 'Prendre rendez-vous avec';
    private const string SEPARATOR = ' · ';
    /** Both lists give the channels in the order the text names them. */
    private const array DESCRIBED_CHANNELS = ['videoCall' => 'en visio', 'call' => 'par téléphone'];
    private const array CARD_CHANNELS = ['videoCall' => 'Visio', 'call' => 'Téléphone'];

    public function __construct(
        private BookingCards $bookingCards,
        #[Autowire(env: 'APP_SPA_URL')]
        private string $spaUrl,
    ) {
    }

    public function create(string $code, PublicBookingCard $card, ?PublicHost $host): LinkPreviewResource
    {
        $link = sprintf('%s/booking/%s', $this->spaUrl, rawurlencode($code));

        return null === $host ? $this->siteCard($link) : $this->hostCard($link, $card, $host);
    }

    private function siteCard(string $link): LinkPreviewResource
    {
        return new LinkPreviewResource(self::SITE_TITLE, self::SITE_DESCRIPTION, $link, $this->spaUrl.self::SITE_CARD, sprintf('%s : %s', self::SITE_TITLE, lcfirst(self::SITE_DESCRIPTION)));
    }

    private function hostCard(string $link, PublicBookingCard $card, PublicHost $host): LinkPreviewResource
    {
        $name = trim(sprintf('%s %s', $host->firstName, $host->lastName));
        $title = sprintf('%s %s%s%s', self::INVITATION, $name, self::SEPARATOR, $host->organization);
        $duration = sprintf('%d min', $card->slotMinutes);
        $description = sprintf('%s, %s', $duration, self::inWords(self::wordsOf($card->channels, self::DESCRIBED_CHANNELS)));
        $picture = $this->bookingCards->urlOf(new BookingCard($name, self::initialsOf($host), (string) $host->organization, $duration, implode(self::SEPARATOR, self::wordsOf($card->channels, self::CARD_CHANNELS)), $host->pictureUrl, $host->organizationLogoUrl));

        return new LinkPreviewResource($title, $description, $link, $picture, sprintf('%s, %s', $title, $description));
    }

    /**
     * @param list<string>          $channels
     * @param array<string, string> $words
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
