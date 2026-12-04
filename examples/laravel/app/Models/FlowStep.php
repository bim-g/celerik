<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A step of the editable diagram: its text, shape and color, and next, the steps it leads to
 * with their arrows' labels ([3 => 'Yes', 4 => 'No']), saved as JSON.
 *
 * @property int $id
 * @property string $text
 * @property string $shape
 * @property string|null $color
 * @property array<int, string|null> $next
 */
class FlowStep extends Model
{
    protected $fillable = ['text', 'shape', 'color', 'next'];

    protected $attributes = ['next' => '{}'];

    protected function casts(): array
    {
        return ['next' => 'array'];
    }
}
