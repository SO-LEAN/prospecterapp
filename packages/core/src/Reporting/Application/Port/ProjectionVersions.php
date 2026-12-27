<?php

declare(strict_types=1);

namespace Prospecter\Core\Reporting\Application\Port;

interface ProjectionVersions
{
    public function active(): ?int;

    /**
     * @return list<int>
     */
    public function live(): array;

    public function abandonBuilding(): void;

    public function removeAbandoned(): void;

    public function startBuilding(int $version): void;

    public function activate(int $version): void;
}
