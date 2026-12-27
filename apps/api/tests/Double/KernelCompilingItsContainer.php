<?php

declare(strict_types=1);

namespace Tests\App\Double;

use App\Kernel;

/**
 * A test kernel that compiles its container without dumping it, so that a test sees the deprecations the compilation
 * raises.
 */
final class KernelCompilingItsContainer extends Kernel
{
    public function compileContainer(): void
    {
        $this->initializeBundles();
        $this->buildContainer()->compile(resolveEnvPlaceholders: false);
    }
}
