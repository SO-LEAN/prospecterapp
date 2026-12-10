<?php

declare(strict_types=1);

namespace Tests\App\Api;

use App\Shared\Typed;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * openapi.json is committed (the front generates its types from it): it must describe the API as the code does.
 */
#[Group('api')]
class OpenApiContractTest extends KernelTestCase
{
    private const int FIRST_ERROR_STATUS = 400;

    public function testCommittedContractMatchesTheCode(): void
    {
        $this->assertJsonStringEqualsJsonFile(
            Typed::string(self::getContainer()->getParameter('kernel.project_dir')).'/openapi.json',
            $this->dumpedContract(),
            'apps/api/openapi.json is out of date: run `make api-doc` and commit the result (it also regenerates the front types).',
        );
    }

    public function testErrorResponsesAreProblemDetails(): void
    {
        $contract = Typed::document(json_decode($this->dumpedContract(), true, flags: JSON_THROW_ON_ERROR));

        $this->assertSame(['application/problem+json'], $this->errorMediaTypes($contract));
    }

    private function dumpedContract(): string
    {
        $command = new Application(self::bootKernel())->find('nelmio:apidoc:dump');
        $tester = new CommandTester($command);
        $tester->execute(['--format' => 'json']);

        return $tester->getDisplay();
    }

    /**
     * @param array<string, mixed> $contract
     *
     * @return list<string>
     */
    private function errorMediaTypes(array $contract): array
    {
        $mediaTypes = [];
        foreach (Typed::documents($contract['paths']) as $operations) {
            foreach (Typed::documents($operations) as $operation) {
                foreach (Typed::document($operation['responses']) as $status => $response) {
                    $mediaTypes = [...$mediaTypes, ...$this->errorResponseMediaTypes((int) $status, Typed::document($response))];
                }
            }
        }

        return array_values(array_unique($mediaTypes));
    }

    /**
     * @param array<string, mixed> $response
     *
     * @return list<string>
     */
    private function errorResponseMediaTypes(int $status, array $response): array
    {
        if ($status < self::FIRST_ERROR_STATUS || !isset($response['content'])) {
            return [];
        }

        return array_keys(Typed::document($response['content']));
    }
}
