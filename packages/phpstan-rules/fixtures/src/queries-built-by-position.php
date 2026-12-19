<?php

declare(strict_types=1);

use Prospecter\Core\Prospecting\Application\Timeline\ViewTimeline\ViewTimeline;

$now = new DateTimeImmutable('2026-11-22');

new ViewTimeline('prospector', 'person', $now, 'after');
