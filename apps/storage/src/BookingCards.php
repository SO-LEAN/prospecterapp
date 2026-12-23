<?php

declare(strict_types=1);

namespace App;

use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final readonly class BookingCards
{
    /**
     * Change it with the painting, so that every card is painted again (ADR 0259).
     */
    private const string PAINTING = '1';
    private const string CONTENT_TYPE = 'image/png';

    public function __construct(private Bucket $bucket, private Resizer $resizer, private BookingCardPainter $painter, private string $publicUrl)
    {
    }

    public function urlOf(BookingCard $card): string
    {
        $key = sprintf('booking-cards/%s.png', hash('sha256', self::PAINTING.serialize($card)));
        if (null === $this->bucket->describe($key)) {
            $this->bucket->put($key, new StoredFile($this->painter->paint($card, $this->imageAt($card->pictureUrl), $this->imageAt($card->logoUrl)), self::CONTENT_TYPE));
        }

        return sprintf('%s/%s', $this->publicUrl, $key);
    }

    /**
     * It reads the medium size, because the small one is smaller than the card shows it.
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
