<?php

declare(strict_types=1);

namespace Caelrik\Ui\Data;

use RuntimeException;

/**
 * A new grid row with values its editors refuse (Grid::newRow()): answer it with a 422 and
 * toArray(), and the grid shows each message under its field.
 */
final class InvalidNewRow extends RuntimeException
{
    /**
     * @param array<string, string> $errors A message per refused field.
     */
    public function __construct(public readonly array $errors)
    {
        parent::__construct((string) reset($errors));
    }

    /**
     * The answer the grid reads: {"message": "...", "errors": {"field": ["..."]}}, as Laravel
     * answers a failed validation.
     *
     * @return array{message: string, errors: array<string, list<string>>}
     */
    public function toArray(): array
    {
        return [
            'message' => $this->getMessage(),
            'errors' => array_map(static fn (string $message): array => [$message], $this->errors),
        ];
    }
}
