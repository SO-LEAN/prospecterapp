<?php

declare(strict_types=1);

namespace Tests\App\Api;

use PHPUnit\Framework\Attributes\Group;
use Tests\App\Base\ApiTestCase;
use Tests\App\Base\CallsTheMcpServer;

/**
 * An AI asks which persons and organizations Prospecter knows before creating any (ADR 0173). The tool adapts
 * `POST /api/identifications` (ADR 0211): its arguments become the endpoint's input, and its schema refuses more than
 * a hundred of a kind before the tool runs. The input then refuses what the endpoint refuses.
 */
#[Group('api')]
class IdentifyToolApiTest extends ApiTestCase
{
    use CallsTheMcpServer;

    public function testThePersonsAndTheOrganizationsAreIdentifiedInTheOrderGiven(): void
    {
        $this->login();

        $identified = $this->answerOf($this->callWithoutHandshake('identify', [
            'organizations' => [['emails' => ['contact@babbage.test']], ['name' => 'Initech']],
            'persons' => [
                ['emails' => ['ada@babbage.test']],
                ['firstName' => 'Grace', 'lastName' => 'Hopper'],
                ['firstName' => 'Ada', 'lastName' => 'Lovelace', 'organization' => 0],
            ],
        ]));

        $this->assertSame([['known', ['Babbage & Co SAS']], ['new', []]], self::described(self::recordsAt($identified, 'organizations')));
        $this->assertSame([['known', ['Ada Lovelace']], ['new', []], ['toConfirm', ['Ada Lovelace']]], self::described(self::recordsAt($identified, 'persons')));
    }

    public function testAClueRefusedByTheEndpointIsRefusedAlike(): void
    {
        $this->login();

        $refused = $this->answerOf($this->callWithoutHandshake('identify', ['organizations' => [['name' => str_repeat('a', 256)]]]));

        $this->assertSame([422, ['organizations[0].name']], [$refused['status'], $this->violatedFields($refused)]);
    }

    public function testMoreThanAHundredOfAKindAreRefused(): void
    {
        $this->login();

        $this->sendWithoutHandshake('identify', ['organizations' => array_fill(0, 101, ['name' => 'Babbage'])]);

        $this->assertSame(-32602, self::valueAt($this->responseData(), 'error', 'code'));
    }

    /**
     * @param list<array<string, mixed>> $identifications
     *
     * @return list<array{string, list<string>}>
     */
    private static function described(array $identifications): array
    {
        return array_map(static fn (array $identification): array => [self::stringAt($identification, 'status'), array_map(static fn (array $candidate): string => self::stringAt($candidate, 'name'), self::recordsAt($identification, 'candidates'))], $identifications);
    }
}
