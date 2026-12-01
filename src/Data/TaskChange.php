<?php

declare(strict_types=1);

namespace Caelrik\Ui\Data;

use DateTimeImmutable;

/**
 * A checked change of a Gantt chart's task (Gantt::taskChange()): its new first and last
 * days (both included, the same day for a milestone), and its progress from 0 to 100, or
 * null when none was sent (a milestone, or a task without progress).
 */
final class TaskChange
{
    public function __construct(
        public readonly DateTimeImmutable $start,
        public readonly DateTimeImmutable $end,
        public readonly ?int $progress,
    ) {
    }
}
