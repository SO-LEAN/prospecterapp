<?php

declare(strict_types=1);

namespace App\Shared\DependencyInjection;

use App\Shared\Typed;
use Symfony\Component\Config\Resource\FileResource;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * The declaration is the only list of the publishing contexts, because the infrastructure reads it too.
 */
final class ContextTablesPass implements CompilerPassInterface
{
    public const string FILE = '/config/tables.json';
    public const string PARAMETER = 'app.context_tables';
    public const string EVERY_CONTEXT = 'app.every_context_table';
    private const string TABLE_NAME = '%env(DYNAMODB_TABLE_PREFIX)%-';

    public function process(ContainerBuilder $container): void
    {
        $file = Typed::string($container->getParameter('kernel.project_dir')).self::FILE;
        $container->addResource(new FileResource($file));
        $tables = self::tablesIn($file);

        $container->setParameter(self::PARAMETER, self::tablesNamed(self::publishing($tables)));
        $container->setParameter(self::EVERY_CONTEXT, self::tablesNamed(array_keys($tables)));
    }

    /**
     * @param list<string> $contexts
     *
     * @return array<string, string> each context's table name
     */
    private static function tablesNamed(array $contexts): array
    {
        return array_combine($contexts, array_map(static fn (string $context): string => self::TABLE_NAME.$context, $contexts));
    }

    /**
     * @return array<string, mixed> each context's declared table
     */
    private static function tablesIn(string $file): array
    {
        return Typed::document(Typed::document(json_decode((string) file_get_contents($file), true, flags: \JSON_THROW_ON_ERROR))['tables']);
    }

    /**
     * @param array<string, mixed> $tables
     *
     * @return list<string>
     */
    private static function publishing(array $tables): array
    {
        return array_keys(array_filter($tables, static fn (mixed $table): bool => Typed::bool(Typed::document($table)['publishes'])));
    }
}
