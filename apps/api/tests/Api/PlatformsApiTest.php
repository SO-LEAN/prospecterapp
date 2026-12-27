<?php

declare(strict_types=1);

namespace Tests\App\Api;

use PHPUnit\Framework\Attributes\Group;
use Tests\App\Base\ApiTestCase;
use Tests\App\Base\ReadsResources;

/**
 * My prospecting platforms follow my account, whatever the device. I alone read them.
 */
#[Group('api')]
class PlatformsApiTest extends ApiTestCase
{
    use ReadsResources;

    public function testAMemberHasNoPlatformByDefaultAndMayChangeThem(): void
    {
        $this->login();

        $platforms = $this->requestJson('GET', '/api/me/platforms');

        $this->assertResponseIsSuccessful();
        $this->assertSame([], $platforms['platforms']);
        $this->assertSame(['href' => '/api/me/platforms', 'method' => 'PATCH'], self::valueAt($platforms, '_links', 'changeMyPlatforms'));
    }

    public function testAMemberChangesTheirPlatformsAndFindsThemAgain(): void
    {
        $this->login();

        $changed = $this->requestJson('PATCH', '/api/me/platforms', ['platforms' => ['https://www.malt.fr/', 'collective.work']]);
        $this->assertResponseIsSuccessful();
        $expected = [['address' => 'https://www.malt.fr/', 'host' => 'malt.fr'], ['address' => 'https://collective.work', 'host' => 'collective.work']];
        $this->assertSame($expected, $changed['platforms']);

        $read = $this->requestJson('GET', '/api/me/platforms');
        $this->assertSame($expected, $read['platforms']);
    }

    public function testTheListIsRequired(): void
    {
        $this->login();

        $problem = $this->requestJson('PATCH', '/api/me/platforms', []);

        $this->assertResponseStatusCodeSame(422);
        $this->assertSame(['platforms'], $this->violatedFields($problem));
    }
}
