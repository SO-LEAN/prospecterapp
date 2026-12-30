<?php

declare(strict_types=1);

namespace Tests\App\Api;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Tests\App\Base\ApiTestCase;
use Tests\App\Base\ReadsResources;

/**
 * My language follows my account on every device. I have none until I choose French or English, and no other member
 * shares it.
 */
#[Group('api')]
class LanguageApiTest extends ApiTestCase
{
    use ReadsResources;

    #[DataProvider('members')]
    public function testEveryMemberHasNoLanguageUntilTheyChooseOne(string $member): void
    {
        $this->login($member);

        $account = $this->requestJson('GET', '/api/me');

        $this->assertResponseIsSuccessful();
        $this->assertNull($account['language']);
        $this->assertSame(['href' => '/api/me/language', 'method' => 'PUT'], self::valueAt($account, '_links', 'changeMyLanguage'));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function members(): iterable
    {
        yield 'a prospector with the personal data' => ['prospector-user'];
        yield 'a prospector without the personal data' => ['assistant-user'];
    }

    #[DataProvider('members')]
    public function testEveryMemberChoosesTheirLanguageAndFindsItAgain(string $member): void
    {
        $this->login($member);

        $changed = $this->requestJson('PUT', '/api/me/language', ['language' => 'en']);
        $this->assertResponseIsSuccessful();
        $this->assertSame('en', $changed['language']);

        $read = $this->requestJson('GET', '/api/me');
        $this->assertSame('en', $read['language']);
    }

    public function testMyLanguageIsMineOnly(): void
    {
        $this->login();
        $this->requestJson('PUT', '/api/me/language', ['language' => 'en']);

        $this->login('assistant-user');
        $theirs = $this->requestJson('GET', '/api/me');

        $this->assertNull($theirs['language']);
    }

    public function testALanguageNotOfferedIsRefused(): void
    {
        $this->login();

        $problem = $this->requestJson('PUT', '/api/me/language', ['language' => 'de']);

        $this->assertResponseStatusCodeSame(422);
        $this->assertSame([['propertyPath' => 'language', 'title' => 'Prospecter speaks French (fr) or English (en)', 'reason' => 'languageNotOffered', 'context' => ['language' => 'de']]], $problem['violations']);
        $this->assertSame('languageNotOffered', $problem['reason']);
    }

    public function testTheLanguageIsRequired(): void
    {
        $this->login();

        $problem = $this->requestJson('PUT', '/api/me/language', []);

        $this->assertResponseStatusCodeSame(422);
        $violation = self::recordAt($problem, 'violations', 0);
        $this->assertSame(['language', 'This value should not be null.', null], [$violation['propertyPath'], $violation['title'], $violation['reason'] ?? null]);
    }
}
