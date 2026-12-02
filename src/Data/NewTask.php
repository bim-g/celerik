<?php

declare(strict_types=1);

namespace Caelrik\Ui\Data;

use DateTimeImmutable;

/**
 * A checked new task of a Gantt chart (Gantt::newTask()): its name, its first and last days
 * (the same day for a milestone), its progress from 0 to 100 or null, and whether it is a
 * milestone. Save it, then answer with its id: {"id": "..."}.
 */
final class NewTask
{
    public function __construct(
        public readonly string $name,
        public readonly DateTimeImmutable $start,
        public readonly DateTimeImmutable $end,
        public readonly ?int $progress,
        public readonly bool $milestone,
    ) {
    }
}
