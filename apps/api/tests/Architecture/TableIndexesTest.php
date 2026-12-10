<?php

declare(strict_types=1);

namespace Tests\App\Architecture;

use App\Shared\Persistence\Table;
use App\Shared\Typed;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Each context's table carries the indexes its context uses, and only those (`config/tables.json`, read by `Tables`
 * and by the infrastructure). A context uses an index when its code queries it (`Table::BY_GSI1`), writes its keys
 * (`'GSI1PK'`), or calls `SearchIndexes`, which queries and writes the search indexes. An index the consistency check
 * queries counts for the table it queries.
 */
class TableIndexesTest extends TestCase
{
    private const string DECLARATION = '/config/tables.json';
    private const string SEARCH_INDEXES = 'Shared/Persistence/SearchIndexes.php';
    private const string CONSISTENCY = 'Consistency/ContextTables.php';
    private const string QUERIED = '/Table::(BY_\w+)/';
    private const string TABLE_QUERIED = '/\$this->(\w+)Table->.*Table::(BY_\w+)/';

    private const array CONTEXTS = [
        'Accounts' => 'accounts',
        'Booking' => 'booking',
        'Campaigns' => 'campaigns',
        'Connectors' => 'connectors',
        'PersonalData' => 'personal-data',
        'Prospecting' => 'prospecting',
        'Reporting' => 'reporting',
    ];

    #[DataProvider('contexts')]
    public function testAContextUsesOnlyTheIndexesItsTableDeclares(string $folder, string $context): void
    {
        $this->assertSame([], array_values(array_diff($this->usedBy($folder, $context), $this->declaredFor($context))));
    }

    #[DataProvider('contexts')]
    public function testATableDeclaresOnlyTheIndexesItsContextUses(string $folder, string $context): void
    {
        $this->assertSame([], array_values(array_diff($this->declaredFor($context), $this->usedBy($folder, $context))));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function contexts(): iterable
    {
        foreach (self::CONTEXTS as $folder => $context) {
            yield $folder => [$folder, $context];
        }
    }

    /**
     * @return list<string>
     */
    private function declaredFor(string $context): array
    {
        return Typed::strings(Typed::document(Typed::document($this->declaration()['tables'])[$context])['indexes']);
    }

    /**
     * @return list<string> the indexes the context's code and the consistency check use on the context's table, sorted
     */
    private function usedBy(string $folder, string $context): array
    {
        $used = [...$this->usedIn($folder), ...$this->usedByTheConsistencyCheckOn($context)];
        $used = array_values(array_unique($used));
        sort($used);

        return $used;
    }

    /**
     * @return list<string>
     */
    private function usedIn(string $folder): array
    {
        $used = [];

        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($this->source($folder), \FilesystemIterator::SKIP_DOTS)) as $file) {
            $code = (string) file_get_contents(Typed::object($file, \SplFileInfo::class)->getPathname());
            $used = [...$used, ...$this->indexesIn($code), ...(str_contains($code, 'SearchIndexes::') ? $this->indexesIn((string) file_get_contents($this->source(self::SEARCH_INDEXES))) : [])];
        }

        return $used;
    }

    /**
     * @return list<string> the indexes the code queries or whose keys it writes
     */
    private function indexesIn(string $code): array
    {
        preg_match_all(self::QUERIED, $code, $queried);
        $written = array_filter(array_keys($this->indexes()), fn (string $index): bool => str_contains($code, "'".$this->partitionOf($index)."'"));

        return [...array_map(self::indexNamed(...), $queried[1]), ...$written];
    }

    /**
     * @return list<string>
     */
    private function usedByTheConsistencyCheckOn(string $context): array
    {
        preg_match_all(self::TABLE_QUERIED, (string) file_get_contents($this->source(self::CONSISTENCY)), $queried, \PREG_SET_ORDER);
        $onTheTable = array_filter($queried, static fn (array $match): bool => self::contextOfTheProperty($match[1]) === $context);

        return array_values(array_map(static fn (array $match): string => self::indexNamed($match[2]), $onTheTable));
    }

    private static function contextOfTheProperty(string $property): string
    {
        return strtolower((string) preg_replace('/(?<!^)[A-Z]/', '-$0', $property));
    }

    private static function indexNamed(string $constant): string
    {
        return Typed::string(Table::{$constant});
    }

    private function partitionOf(string $index): string
    {
        return Typed::string(Typed::document($this->indexes()[$index])['partition']);
    }

    /**
     * @return array<string, mixed>
     */
    private function indexes(): array
    {
        return Typed::document($this->declaration()['indexes']);
    }

    /**
     * @return array<string, mixed>
     */
    private function declaration(): array
    {
        return Typed::document(json_decode((string) file_get_contents(dirname(__DIR__, 2).self::DECLARATION), true, flags: \JSON_THROW_ON_ERROR));
    }

    private function source(string $path): string
    {
        return dirname(__DIR__, 2).'/src/'.$path;
    }
}
