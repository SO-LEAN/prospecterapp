<?php

declare(strict_types=1);

namespace App;

use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The booking links' preview cards, painted once and kept in the bucket under `booking-cards/<digest>.png`. The digest
 * covers what the card shows and how it is painted: a new picture, name or duration, or a new painting, gives a new
 * address, so the platforms that keep a card fetch the new one. The bucket forgets a card 30 days after it was painted
 * (infra/bucket.tf), and the next request paints it again.
 */
final readonly class BookingCards
{
    /**
     * Change it with the painting, so that every card is painted again.
     */
    private const string PAINTING = '1';
    private const string CONTENT_TYPE = 'image/png';

    public function __construct(private Bucket $bucket, private Resizer $resizer, private BookingCardPainter $painter, private string $publicUrl)
    {
    }

    /**
     * @return string the card's public URL
     */
    public function urlOf(BookingCard $card): string
    {
        $key = sprintf('booking-cards/%s.png', hash('sha256', self::PAINTING.serialize($card)));
        if (null === $this->bucket->describe($key)) {
            $this->bucket->put($key, new StoredFile($this->painter->paint($card, $this->imageAt($card->pictureUrl), $this->imageAt($card->logoUrl)), self::CONTENT_TYPE));
        }

        return sprintf('%s/%s', $this->publicUrl, $key);
    }

    /**
     * The image's medium size, which is larger than the card shows it. An address the bucket does not hold, outside
     * this storage or removed meanwhile, shows nothing.
     */
    private function imageAt(?string $url): ?\GdImage
    {
        if (null === $url) {
            return null;
        }

        try {
            return imagecreatefromstring($this->resizer->copy(substr($url, strlen($this->publicUrl.'/')), ImageSize::Medium)->contents) ?: null;
        } catch (NotFoundHttpException) {
            return null;
        }
    }
}
