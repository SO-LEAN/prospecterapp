<?php

declare(strict_types=1);

namespace Tests\App\Shared\DependencyInjection;

use App\Shared\DependencyInjection\ContextTablesPass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Resource\FileResource;
use Symfony\Component\DependencyInjection\ContainerBuilder;

class ContextTablesPassTest extends TestCase
{
    private string $projectDir;

    protected function setUp(): void
    {
        $this->projectDir = sys_get_temp_dir().'/'.uniqid('context-tables-', true);
        mkdir($this->projectDir.'/config', recursive: true);
        file_put_contents($this->projectDir.'/config/tables.json', json_encode(['indexes' => [], 'tables' => [
            'accounts' => ['indexes' => [], 'publishes' => true],
            'reporting' => ['indexes' => [], 'publishes' => false],
            'personal-data' => ['indexes' => [], 'publishes' => true],
        ]], \JSON_THROW_ON_ERROR));
    }

    protected function tearDown(): void
    {
        unlink($this->projectDir.'/config/tables.json');
        rmdir($this->projectDir.'/config');
        rmdir($this->projectDir);
    }

    public function testTheContextTablesAreTheTablesOfTheContextsDeclaredPublishing(): void
    {
        $container = $this->processed();

        $this->assertSame(
            ['accounts' => '%env(DYNAMODB_TABLE_PREFIX)%-accounts', 'personal-data' => '%env(DYNAMODB_TABLE_PREFIX)%-personal-data'],
            $container->getParameter('app.context_tables'),
        );
    }

    public function testEveryContextTableIsTheTableOfEachContextDeclared(): void
    {
        $container = $this->processed();

        $this->assertSame(
            ['accounts' => '%env(DYNAMODB_TABLE_PREFIX)%-accounts', 'reporting' => '%env(DYNAMODB_TABLE_PREFIX)%-reporting', 'personal-data' => '%env(DYNAMODB_TABLE_PREFIX)%-personal-data'],
            $container->getParameter('app.every_context_table'),
        );
    }

    public function testAChangedDeclarationRebuildsTheContainer(): void
    {
        $container = $this->processed();

        $this->assertContainsEquals(new FileResource($this->projectDir.'/config/tables.json'), $container->getResources());
    }

    private function processed(): ContainerBuilder
    {
        $container = new ContainerBuilder();
        $container->setParameter('kernel.project_dir', $this->projectDir);
        new ContextTablesPass()->process($container);

        return $container;
    }
}
