<?php

declare(strict_types=1);

namespace App\Shared;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag(self::TAG)]
interface ScheduledTask
{
    public const string TAG = 'app.scheduled_task';

    public function name(): string;

    /**
     * @return array<string, int> the counts of what the task did
     */
    public function run(): array;
}
