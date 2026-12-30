<?php

declare(strict_types=1);

namespace Tests\App\Api;

use PHPUnit\Framework\Attributes\Group;
use Tests\App\Base\ActsAsItsEndpoint;
use Tests\App\Base\ApiTestCase;
use Tests\App\Double\TheWeb;

/**
 * An AI changes its member's reminders, platforms, language and profile, as its member does on the screens (ADR 0163): every
 * member, each their own.
 */
#[Group('api')]
class MySettingsToolsApiTest extends ApiTestCase
{
    use ActsAsItsEndpoint;

    private const string PICTURE_ON_THE_WEB = TheWeb::HOST.'/michel.png';

    public function testTheAiChangesTheRemindersOfItsMember(): void
    {
        $reminders = ['enabled' => true, 'minutesBefore' => 30];

        $changed = $this->assertTheToolActsAsItsEndpoint('update-my-reminders', $reminders);

        $this->assertSame([true, 30], [$changed['enabled'], $changed['minutesBefore']]);
    }

    public function testTheAiChangesThePlatformsOfItsMember(): void
    {
        $changed = $this->assertTheToolActsAsItsEndpoint('set-my-platforms', ['platforms' => ['https://www.malt.fr/']]);

        $this->assertSame([['address' => 'https://www.malt.fr/', 'host' => 'malt.fr']], $changed['platforms']);
    }

    public function testTheAiChangesTheLanguageOfItsMember(): void
    {
        $account = $this->assertTheToolActsAsItsEndpoint('set-my-language', ['language' => 'en']);

        $this->assertSame('en', $account['language']);
    }

    public function testTheAiRenamesItsMember(): void
    {
        $name = ['firstName' => 'Michel', 'lastName' => 'Durand'];

        $account = $this->assertTheToolActsAsItsEndpoint('set-my-name', $name);

        $this->assertSame(['Michel', 'Durand'], [self::valueAt($account, 'name', 'firstName'), self::valueAt($account, 'name', 'lastName')]);
    }

    public function testTheAiChangesTheContactDetailsOfItsMember(): void
    {
        $details = ['email' => 'prospector@solean-it.io', 'phoneNumber' => '+33612345678', 'language' => 'FR', 'links' => ['https://www.linkedin.com/in/michel-durand']];

        $account = $this->assertTheToolActsAsItsEndpoint('update-my-contact-details', $details);

        $this->assertSame('+33 6 12 34 56 78', self::valueAt($account, 'contactDetails', 'phoneNumber'));
    }

    public function testTheAiGivesThePictureOfItsMemberByItsAddressOnTheWeb(): void
    {
        $this->keepTheKernel();
        self::service(TheWeb::class)->publish(self::PICTURE_ON_THE_WEB, (string) file_get_contents(__DIR__.'/../Fixtures/logo.png'));

        $account = $this->assertTheToolActsAsItsEndpoint('set-my-picture', ['url' => self::PICTURE_ON_THE_WEB]);

        $this->assertStringEndsWith('.png', self::stringAt($account, 'picture', 'url'));
    }
}
