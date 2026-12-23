<?php

declare(strict_types=1);

namespace App;

use Bref\SymfonyBridge\BrefKernel;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;

class Kernel extends BrefKernel
{
    use MicroKernelTrait;

    /**
     * An AWS Lambda runs its package read-only. MiniStack's local Lambdas and the command line run on Bref's images
     * too, but they write in the mounted repository and share its cache (ADR 0054, 0082).
     */
    public function isLambda(): bool
    {
        return parent::isLambda() && !is_writable($this->getProjectDir());
    }

    /**
     * @return list<string>
     */
    private function getAllowedEnvs(): array
    {
        return ['prod', 'dev', 'test'];
    }
}
