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
    private const string TABLE_NAME = '%env(DYNAMODB_TABLE_PREFIX)%-';

    public function process(ContainerBuilder $container): void
    {
        $file = Typed::string($container->getParameter('kernel.project_dir')).self::FILE;
        $container->addResource(new FileResource($file));
        $publishing = self::publishingIn($file);

        $container->setParameter(self::PARAMETER, array_combine($publishing, array_map(self::tableNamed(...), $publishing)));
    }

    private static function tableNamed(string $context): string
    {
        return self::TABLE_NAME.$context;
    }

    /**
     * @return list<string>
     */
    private static function publishingIn(string $file): array
    {
        $tables = Typed::document(Typed::document(json_decode((string) file_get_contents($file), true, flags: \JSON_THROW_ON_ERROR))['tables']);

        return array_keys(array_filter($tables, static fn (mixed $table): bool => Typed::bool(Typed::document($table)['publishes'])));
    }
}
