<?php

declare(strict_types=1);

namespace App\Tests;

use App\Bucket;
use App\StoredFile;
use App\Typed;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;

/**
 * A booking link's preview card, painted for the API in MiniStack's test bucket, recreated before each test.
 */
class BookingCardsTest extends WebTestCase
{
    private const string PUBLIC_URL = 'http://static.test.prospecter.io/storage/';
    private const array CAMILLE = [
        'name' => 'Camille Martin',
        'initials' => 'CM',
        'organization' => 'SOLEAN IT',
        'duration' => '30 min',
        'channels' => 'Visio · Téléphone',
        'pictureUrl' => null,
        'logoUrl' => null,
    ];

    /**
     * Inside the host's ring, above their initials.
     */
    private const array IN_THE_RING = [164, 260];
    /**
     * At the top left: inside the logo's tile, left of the logo, then inside the logo, above the drawing of
     * Prospecter's vein.
     */
    private const array LOGO_EDGE = [84, 96];
    private const array LOGO_MIDDLE = [104, 80];
    /**
     * Between the host's text, which ends 360 px from the right edge, and the slots' pattern.
     */
    private const array RIGHT_OF_THE_TEXT = [842, 150, 870, 480];
    private const string INK = '#07141B';
    private const string DARK_GOLD = '#3B2F14';
    private const string WHITE = '#FFFFFF';
    private const string PETROL = '#0E7C84';
    /**
     * The fixture logo's ground.
     */
    private const string PINK = '#EF2A67';

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->bucket()->recreate();
    }

    public function testAServiceGetsTheCardPaintedInTheBucket(): void
    {
        $url = $this->cardOf(self::CAMILLE);

        $this->assertResponseStatusCodeSame(201);
        $this->assertMatchesRegularExpression('#^http://static\.test\.prospecter\.io/storage/booking-cards/[0-9a-f]{64}\.png$#', $url);
        $card = $this->bucket()->fileAt($this->keyOf($url));
        $this->assertSame('image/png', $card?->contentType);
        $this->assertSame([1200, 630], array_slice(Typed::array(getimagesizefromstring($card->contents)), 0, 2));
    }

    public function testACardIsPaintedOnce(): void
    {
        $key = $this->keyOf($this->cardOf(self::CAMILLE));
        $this->bucket()->put($key, new StoredFile('already painted', 'image/png'));

        $url = $this->cardOf(self::CAMILLE);

        $this->assertSame($key, $this->keyOf($url));
        $this->assertSame('already painted', $this->bucket()->fileAt($key)?->contents);
    }

    public function testAnotherCardGetsAnotherAddress(): void
    {
        $url = $this->cardOf(self::CAMILLE);

        $this->assertNotSame($url, $this->cardOf([...self::CAMILLE, 'duration' => '60 min']));
    }

    public function testTheCardShowsTheHostsPictureInItsRing(): void
    {
        $url = $this->cardOf([...self::CAMILLE, 'pictureUrl' => $this->stored()]);

        $this->assertSame(self::PINK, $this->colorAt($url, ...self::IN_THE_RING));
    }

    public function testWithoutPictureTheRingHoldsTheInitialsOnDarkGold(): void
    {
        $url = $this->cardOf(self::CAMILLE);

        $this->assertSame(self::DARK_GOLD, $this->colorAt($url, ...self::IN_THE_RING));
    }

    public function testAPictureOutsideTheStorageIsNotFetched(): void
    {
        $url = $this->cardOf([...self::CAMILLE, 'pictureUrl' => 'https://elsewhere.test/storage/2026/12/camille.png']);

        $this->assertSame(self::DARK_GOLD, $this->colorAt($url, ...self::IN_THE_RING));
    }

    public function testARemovedPictureLeavesTheInitials(): void
    {
        $picture = $this->stored();
        $this->client->request('DELETE', '/files/'.$this->keyOf($picture), server: ['HTTP_X_STORAGE_TOKEN' => 'test-storage-token']);

        $url = $this->cardOf([...self::CAMILLE, 'pictureUrl' => $picture]);

        $this->assertSame(self::DARK_GOLD, $this->colorAt($url, ...self::IN_THE_RING));
    }

    public function testTheCardShowsTheAccountsLogoOnAWhiteTile(): void
    {
        $url = $this->cardOf([...self::CAMILLE, 'logoUrl' => $this->stored()]);

        $this->assertSame([self::WHITE, self::PINK], [$this->colorAt($url, ...self::LOGO_EDGE), $this->colorAt($url, ...self::LOGO_MIDDLE)]);
    }

    public function testWithoutLogoTheCardShowsProspecters(): void
    {
        $url = $this->cardOf(self::CAMILLE);

        $this->assertSame([self::PETROL, self::PETROL], [$this->colorAt($url, ...self::LOGO_EDGE), $this->colorAt($url, ...self::LOGO_MIDDLE)]);
    }

    public function testALongNameAndOrganizationStayInTheirColumn(): void
    {
        $url = $this->cardOf([...self::CAMILLE, 'name' => 'Marie-Bernadette Anne-Sophie de La Rochefoucauld-Montmorency de Saint-Exupéry', 'organization' => 'Société Générale des Grandes Entreprises Françaises Réunies']);

        $this->assertSame([self::INK], array_values(array_unique($this->colorsBetween($url, self::RIGHT_OF_THE_TEXT))));
    }

    public function testOnlyTheServicesOfThePlatformGetACard(): void
    {
        $this->client->request('POST', '/booking-cards', server: ['CONTENT_TYPE' => 'application/json'], content: (string) json_encode(self::CAMILLE));

        $this->assertResponseStatusCodeSame(401);
    }

    public function testACardWithoutItsNameIsRefused(): void
    {
        $card = self::CAMILLE;
        unset($card['name']);

        $this->client->request('POST', '/booking-cards', server: ['HTTP_X_STORAGE_TOKEN' => 'test-storage-token', 'CONTENT_TYPE' => 'application/json'], content: (string) json_encode($card));

        $this->assertResponseStatusCodeSame(400);
        $this->assertStringStartsWith('A booking card is expected', $this->client->getCrawler()->filterXPath('//title')->text());
    }

    /**
     * @param array<string, ?string> $card
     */
    private function cardOf(array $card): string
    {
        $this->client->request('POST', '/booking-cards', server: ['HTTP_X_STORAGE_TOKEN' => 'test-storage-token', 'CONTENT_TYPE' => 'application/json'], content: (string) json_encode($card));

        return Typed::string(Typed::array(json_decode((string) $this->client->getResponse()->getContent(), true))['url'] ?? null);
    }

    /**
     * The fixture logo, stored as the API stores a picture.
     */
    private function stored(): string
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'upload');
        copy(__DIR__.'/Fixtures/logo.png', $path);
        $this->client->request('POST', '/files', files: ['file' => new UploadedFile($path, 'logo.png', 'image/png', test: true)], server: ['HTTP_X_STORAGE_TOKEN' => 'test-storage-token']);

        return Typed::string(Typed::array(json_decode((string) $this->client->getResponse()->getContent(), true))['url']);
    }

    private function colorAt(string $url, int $x, int $y): string
    {
        return self::colorIn($this->pictureOf($url), $x, $y);
    }

    private function pictureOf(string $url): \GdImage
    {
        $card = imagecreatefromstring((string) $this->bucket()->fileAt($this->keyOf($url))?->contents);
        $this->assertInstanceOf(\GdImage::class, $card);

        return $card;
    }

    private static function colorIn(\GdImage $card, int $x, int $y): string
    {
        $color = imagecolorsforindex($card, (int) imagecolorat($card, $x, $y));

        return sprintf('#%02X%02X%02X', $color['red'], $color['green'], $color['blue']);
    }

    /**
     * @param array{int, int, int, int} $box from its left, top, right and bottom
     *
     * @return list<string>
     */
    private function colorsBetween(string $url, array $box): array
    {
        [$left, $top, $right, $bottom] = $box;
        $card = $this->pictureOf($url);
        $colors = [];
        for ($y = $top; $y <= $bottom; ++$y) {
            for ($x = $left; $x <= $right; ++$x) {
                $colors[] = self::colorIn($card, $x, $y);
            }
        }

        return $colors;
    }

    private function keyOf(string $url): string
    {
        return substr($url, strlen(self::PUBLIC_URL));
    }

    private function bucket(): Bucket
    {
        $bucket = self::getContainer()->get(Bucket::class);
        $this->assertInstanceOf(Bucket::class, $bucket);

        return $bucket;
    }
}
