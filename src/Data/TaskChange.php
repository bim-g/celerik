<?php

declare(strict_types=1);

namespace Caelrik\Ui\Data;

use DateTimeImmutable;

/**
 * A checked change of a Gantt chart's task (Gantt::taskChange()): its new first and last
 * days (both included, the same day for a milestone), its progress from 0 to 100, or null
 * when none was sent (a milestone, or a task without progress), its name, or null when
 * none was sent (a change made by dragging), and the ids of the tasks it depends on, or null
 * when they were not sent (an empty list: it depends on none), and the people (or teams,
 * machines...) who work on it, or null when they were not sent.
 */
final class TaskChange
{
    public function __construct(
        public readonly DateTimeImmutable $start,
        public readonly DateTimeImmutable $end,
        public readonly ?int $progress,
        public readonly ?string $name = null,
        /** @var list<string>|null */
        public readonly ?array $depends = null,
        /** @var list<string>|null */
        public readonly ?array $resources = null,
    ) {
    }
}
