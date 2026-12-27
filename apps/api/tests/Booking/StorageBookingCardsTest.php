<?php

declare(strict_types=1);

namespace Tests\App\Booking;

use App\Booking\BookingCard;
use App\Booking\StorageBookingCards;
use App\Shared\StorageEntry;
use App\Shared\TokenOnlyStorageAuthentication;
use App\Shared\Typed;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * The API asks the storage app for a booking card's picture on its internal entry, with the token of the services.
 */
#[Group('unit')]
class StorageBookingCardsTest extends TestCase
{
    public function testTheCardIsSentAsJsonAndItsPictureAddressKept(): void
    {
        $requests = [];
        $http = new MockHttpClient(static function (string $method, string $url, array $options) use (&$requests): MockResponse {
            $requests[] = ['method' => $method, 'url' => $url, 'headers' => Typed::strings($options['headers']), 'body' => Typed::string($options['body'])];

            return new MockResponse('{"url": "https://static.test/storage/booking-cards/abc.png"}', ['http_code' => 201]);
        });
        $cards = new StorageBookingCards(new StorageEntry($http, new TokenOnlyStorageAuthentication(), 'http://storage.internal', 'the-token'));

        $url = $cards->urlOf(new BookingCard('Camille Martin', 'CM', 'SOLEAN IT', '30 min', 'Visio · Téléphone', 'https://static.test/storage/2026/12/a/a.png', null));

        $this->assertSame('https://static.test/storage/booking-cards/abc.png', $url);
        $this->assertSame(['POST', 'http://storage.internal/booking-cards'], [$requests[0]['method'], $requests[0]['url']]);
        $this->assertContains('X-Storage-Token: the-token', $requests[0]['headers']);
        $this->assertContains('Content-Type: application/json', $requests[0]['headers']);
        $this->assertSame(['name' => 'Camille Martin', 'initials' => 'CM', 'organization' => 'SOLEAN IT', 'duration' => '30 min', 'channels' => 'Visio · Téléphone', 'pictureUrl' => 'https://static.test/storage/2026/12/a/a.png', 'logoUrl' => null], json_decode($requests[0]['body'], true));
    }
}
