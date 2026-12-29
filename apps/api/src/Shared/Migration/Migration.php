<?php

declare(strict_types=1);

namespace App\Shared\Migration;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * A change to an instance's data, run once at a deployment. It lives in the context whose table it changes, and calls
 * the core to make the change. It may run again after a failure, or after its function stopped at 15 minutes: it must
 * do no harm then, and carry on where it stopped.
 */
#[AutoconfigureTag(self::TAG)]
interface Migration
{
    public const string TAG = 'app.migration';

    /** its date, YYYYMMDDHHMMSS, which orders the migrations */
    public function version(): string;

    /** the context whose table it changes, as config/tables.json names it */
    public function context(): string;

    public function description(): string;

    public function migrate(): void;
}
