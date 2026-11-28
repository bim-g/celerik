<?php

declare(strict_types=1);

namespace Caelrik\Ui\Data;

/**
 * A checked new grid row (Grid::newRow()): the value of each editable column, typed as its
 * editor reads it, keyed by the column's field.
 */
final class NewRow
{
    /**
     * @param array<string, string|int|float|bool|null> $values
     */
    public function __construct(public readonly array $values)
    {
    }

    /**
     * The answer the grid reads after a save: {"data": {...}}. Pass the row as saved, with
     * the fields the grid needs that the user did not type (its key, e.g. `id`, and any
     * computed column), and a message to show in a toast.
     *
     * @param array<string, mixed>|null $row The saved row; the values typed when null.
     * @return array{data: array<string, mixed>, message?: string}
     */
    public function answer(?array $row = null, ?string $message = null): array
    {
        $answer = ['data' => $row ?? $this->values];
        if ($message !== null) {
            $answer['message'] = $message;
        }

        return $answer;
    }
}
