<?php

declare(strict_types=1);

namespace Tests\App\Architecture;

use PHPUnit\Framework\TestCase;
use Tests\App\Double\KernelCompilingItsContainer;

/**
 * The container compiles without a deprecation, so that the next major version of Symfony takes it as it is. A named
 * autowiring alias is reached through the #[Target] attribute, never through the parameter's name alone.
 */
class ContainerWithoutDeprecationTest extends TestCase
{
    public function testTheContainerCompilesWithoutADeprecation(): void
    {
        $this->assertSame([], $this->deprecationsWhileCompiling());
    }

    /**
     * @return list<string>
     */
    private function deprecationsWhileCompiling(): array
    {
        $deprecations = [];
        set_error_handler(static function (int $type, string $message) use (&$deprecations): bool {
            $deprecations[] = $message;

            return true;
        }, E_USER_DEPRECATED | E_DEPRECATED);

        try {
            new KernelCompilingItsContainer('test', true)->compileContainer();
        } finally {
            restore_error_handler();
        }

        return array_values(array_unique($deprecations));
    }
}
