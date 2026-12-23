<?php

declare(strict_types=1);

namespace App\Tests;

use PHPUnit\Framework\TestCase;

/**
 * Symfony's next major version must accept the container unchanged. A named autowiring alias is therefore reached
 * through the #[Target] attribute, never through the parameter's name alone.
 */
final class ContainerWithoutDeprecationTest extends TestCase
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
