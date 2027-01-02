<?php

declare(strict_types=1);

namespace App\Booking;

use App\Booking\Resource\LinkPreviewResource;
use Prospecter\Core\Booking\Application\PublicLink\PublicBookingCard;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * A host's card is written in the host's language. The site's card is the one `index.html` gives the robots, in French.
 * The robot's `Accept-Language` does not count: the front's distribution neither passes it to the API nor keeps a card
 * by it.
 */
final readonly class LinkPreviewResourceFactory
{
    private const string SITE_TITLE = 'Prospecter';
    private const string SITE_DESCRIPTION = 'Vos prospects, vos échanges et vos rendez-vous, au même endroit.';
    private const string SITE_CARD = '/site-card.png';
    private const string SITE_LANGUAGE = 'fr';
    private const string SEPARATOR = ' · ';
    /** Both lists of channels give them in the order the text names them. */
    private const array WORDS = [
        'fr' => [
            'locale' => 'fr_FR',
            'invitation' => 'Prendre rendez-vous avec',
            'or' => '%s ou %s',
            'describedChannels' => ['videoCall' => 'en visio', 'call' => 'par téléphone'],
            'cardChannels' => ['videoCall' => 'Visio', 'call' => 'Téléphone'],
        ],
        'en' => [
            'locale' => 'en_US',
            'invitation' => 'Book time with',
            'or' => '%s or %s',
            'describedChannels' => ['videoCall' => 'by video call', 'call' => 'by phone'],
            'cardChannels' => ['videoCall' => 'Video call', 'call' => 'Phone'],
        ],
    ];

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
        return new LinkPreviewResource(self::SITE_TITLE, self::SITE_DESCRIPTION, $link, $this->spaUrl.self::SITE_CARD, sprintf('%s : %s', self::SITE_TITLE, lcfirst(self::SITE_DESCRIPTION)), self::SITE_LANGUAGE, self::WORDS[self::SITE_LANGUAGE]['locale']);
    }

    private function hostCard(string $link, PublicBookingCard $card, PublicHost $host): LinkPreviewResource
    {
        $language = $host->language;
        $words = self::WORDS[$language];
        $name = trim(sprintf('%s %s', $host->firstName, $host->lastName));
        $title = sprintf('%s %s%s%s', $words['invitation'], $name, self::SEPARATOR, $host->organization);
        $duration = sprintf('%d min', $card->slotMinutes);
        $description = sprintf('%s, %s', $duration, self::inWords(self::wordsOf($card->channels, $words['describedChannels']), $words['or']));
        $picture = $this->bookingCards->urlOf(new BookingCard($name, self::initialsOf($host), (string) $host->organization, $duration, implode(self::SEPARATOR, self::wordsOf($card->channels, $words['cardChannels'])), $host->pictureUrl, $host->organizationLogoUrl));

        return new LinkPreviewResource($title, $description, $link, $picture, sprintf('%s, %s', $title, $description), $language, $words['locale']);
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
    private static function inWords(array $words, string $or): string
    {
        $last = array_pop($words);

        return [] === $words ? (string) $last : sprintf($or, implode(', ', $words), $last);
    }

    private static function initialsOf(PublicHost $host): string
    {
        return mb_strtoupper(mb_substr((string) $host->firstName, 0, 1).mb_substr((string) $host->lastName, 0, 1));
    }
}
