<?php

declare(strict_types=1);

namespace Caelrik\Ui\Data;

use RuntimeException;

/**
 * A task change a Gantt chart refuses (Gantt::taskChange(), or your own rules, e.g. a task
 * that may not start before the one it depends on ends): answer it with a 422 and toArray();
 * the task goes back as it was and the message is read.
 */
final class InvalidTaskChange extends RuntimeException
{
    /**
     * @return array{message: string}
     */
    public function toArray(): array
    {
        return ['message' => $this->getMessage()];
    }
}
