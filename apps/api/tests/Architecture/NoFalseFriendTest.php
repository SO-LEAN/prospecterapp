<?php

declare(strict_types=1);

namespace Tests\App\Architecture;

use PHPUnit\Framework\TestCase;

/**
 * No file, class, method, enum case or constant of the API is named with a false friend of the writing style's table
 * (`docs/architecture/clean-code.md`, section 14). The core's `NoFalseFriendTest` holds the same patterns.
 */
class NoFalseFriendTest extends TestCase
{
    private const string FALSE_FRIENDS = '/Consult|Civilit|Note(Organization|Campaign)?Exchange|NoteImportedEmail|Ma(k|d)eConform/i';

    private const array WORD_SEPARATORS = ['_', '-'];

    private const string DECLARED_NAME = '/\b(?:class|interface|trait|enum|function|case|const(?:\s+[\w\\\\|?]+)?)\s+(\w+)/';

    public function testNoFileOfTheApiIsNamedWithAFalseFriend(): void
    {
        $this->assertSame([], array_values(array_filter(self::paths(), self::holdsAFalseFriend(...))));
    }

    public function testNoNameDeclaredInTheApiHoldsAFalseFriend(): void
    {
        $misnamed = [];

        foreach (self::paths() as $path) {
            foreach (self::declaredNames($path) as $name) {
                if (self::holdsAFalseFriend($name)) {
                    $misnamed[] = $path.': '.$name;
                }
            }
        }

        $this->assertSame([], $misnamed);
    }

    /**
     * A constant's words are split by underscores. They would hide the false friend from the pattern.
     */
    private static function holdsAFalseFriend(string $name): bool
    {
        return 1 === preg_match(self::FALSE_FRIENDS, str_replace(self::WORD_SEPARATORS, '', $name));
    }

    /**
     * @return list<string> the PHP files of `src` and `tests`, from the API's root
     */
    private static function paths(): array
    {
        $root = dirname(__DIR__, 2).'/';
        $paths = [];

        foreach (['src', 'tests'] as $directory) {
            foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root.$directory, \FilesystemIterator::SKIP_DOTS)) as $file) {
                if ($file instanceof \SplFileInfo && 'php' === $file->getExtension()) {
                    $paths[] = substr($file->getPathname(), strlen($root));
                }
            }
        }

        return $paths;
    }

    /**
     * @return list<string>
     */
    private static function declaredNames(string $path): array
    {
        preg_match_all(self::DECLARED_NAME, (string) file_get_contents(dirname(__DIR__, 2).'/'.$path), $matches);

        return $matches[1];
    }
}
