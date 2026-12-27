<?php

declare(strict_types=1);

namespace Tests\Core\Domain;

use PHPUnit\Framework\TestCase;
use Prospecter\Core\SharedKernel\Domain\Contact\Address;

/** An address points to a place to meet by its street, its postal code or its city. A country alone does not. */
final class AddressTest extends TestCase
{
    public function testAStreetAlonePointsToAPlace(): void
    {
        $this->assertTrue(new Address(street: '3 place Bellecour')->pointsToAPlace());
    }

    public function testAPostalCodeAlonePointsToAPlace(): void
    {
        $this->assertTrue(new Address(postalCode: '69002')->pointsToAPlace());
    }

    public function testACityAlonePointsToAPlace(): void
    {
        $this->assertTrue(new Address(city: 'Lyon')->pointsToAPlace());
    }

    public function testACountryAloneDoesNotPointToAPlace(): void
    {
        $this->assertFalse(new Address(country: 'FR')->pointsToAPlace());
    }
}
