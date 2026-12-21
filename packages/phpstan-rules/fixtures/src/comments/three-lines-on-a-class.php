<?php

declare(strict_types=1);

/**
 * Google refuses an event over 2,500 attendees (ADR 0042).
 * So the invitation splits them.
 * Each batch is its own event.
 *
 * @template T
 */
final class Batch
{
}
