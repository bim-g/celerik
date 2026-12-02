<?php

declare(strict_types=1);

namespace Caelrik\Ui\Components;

use Caelrik\Ui\Component;
use Caelrik\Ui\Support\Html;
use InvalidArgumentException;
use LogicException;

/**
 * A sparkline: a small chart drawn by ECharts, the size of a word, for text, table cells and
 * record views; hovering it shows each value. It is an image named after its values' range
 * ("Revenue, last 7 values: from 8 to 16, lowest 8, highest 16."), or decorative() when the
 * values are written next to it. Caelrik.updateChart(id, [values]) gives it new values.
 *
 *     Sparkline::make()->label('Revenue')->values([8, 9, 12, 11, 14, 13, 16])->type('area')->markLast();
 */
final class Sparkline extends Component
{
    public const TYPES = ['line', 'area', 'bar'];
    public const SIZES = ['sm', 'md', 'lg'];
    public const COLORS = ['primary', 'secondary', 'success', 'danger', 'warning', 'info'];
    public const LABELS = [
        'name' => '{label}, last {count} values: from {first} to {last}, lowest {min}, highest {max}.',
    ];

    private string $label = '';
    private string $type = 'line';
    private string $size = 'md';
    private string $color = 'primary';
    private bool $markLast = false;
    private bool $decorative = false;

    /** @var list<float> */
    private array $values = [];

    /** @var array<string, string> */
    private array $labels = self::LABELS;

    public static function name(): string
    {
        return 'sparkline';
    }

    /**
     * What the values are ("Revenue"): the start of the image's name.
     */
    public function label(string $label): self
    {
        $this->label = $label;

        return $this;
    }

    /**
     * @param list<int|float> $values two or more numbers, oldest first
     */
    public function values(array $values): self
    {
        $this->values = self::numbers($values);

        return $this;
    }

    /**
     * line (default), area (a line over a tinted area) or bar.
     */
    public function type(string $type): self
    {
        if (!in_array($type, self::TYPES, true)) {
            throw new InvalidArgumentException(sprintf('Unknown sparkline type "%s".', $type));
        }
        $this->type = $type;

        return $this;
    }

    /**
     * sm, md (default) or lg; it scales with the text around it.
     */
    public function size(string $size): self
    {
        if (!in_array($size, self::SIZES, true)) {
            throw new InvalidArgumentException(sprintf('Unknown sparkline size "%s".', $size));
        }
        $this->size = $size;

        return $this;
    }

    /**
     * Bootstrap's colors, kept at 3:1 against the page: primary by default.
     */
    public function color(string $color): self
    {
        if (!in_array($color, self::COLORS, true)) {
            throw new InvalidArgumentException(sprintf('Unknown sparkline color "%s".', $color));
        }
        $this->color = $color;

        return $this;
    }

    /**
     * A dot on the last value (line and area).
     */
    public function markLast(bool $mark = true): self
    {
        $this->markLast = $mark;

        return $this;
    }

    /**
     * Hidden from screen readers, when the values are written next to it.
     */
    public function decorative(bool $decorative = true): self
    {
        $this->decorative = $decorative;

        return $this;
    }

    /**
     * @param array<string, string> $labels
     */
    public function labels(array $labels): self
    {
        foreach ($labels as $key => $text) {
            if (!array_key_exists($key, self::LABELS)) {
                throw new InvalidArgumentException(sprintf('Unknown sparkline label "%s".', $key));
            }
            $this->labels[$key] = $text;
        }

        return $this;
    }

    public function toArray(): array
    {
        return array_filter([
            'values' => $this->values,
            'type' => $this->type,
            'markLast' => $this->markLast ?: null,
            'label' => $this->decorative ? null : $this->label,
            'name' => $this->decorative ? null : $this->labels['name'],
        ], static fn (mixed $value): bool => $value !== null);
    }

    public function render(): string
    {
        if ($this->values === []) {
            throw new LogicException('A sparkline needs its values.');
        }
        if (!$this->decorative && trim($this->label) === '') {
            throw new LogicException('A sparkline needs a label, or decorative() next to its written values.');
        }

        return Html::tag('span', array_merge($this->rootAttributes([
            'caelrik-sparkline',
            'caelrik-sparkline-' . $this->size,
            'caelrik-sparkline-' . $this->color,
        ]), [
            'role' => $this->decorative ? null : 'img',
            'aria-label' => $this->decorative
                ? null
                : self::describe($this->labels['name'], $this->label, $this->values),
            'aria-hidden' => $this->decorative ? 'true' : null,
        ]), Html::tag('span', ['class' => 'caelrik-sparkline-chart', 'aria-hidden' => 'true'], ''));
    }

    /**
     * The points of a line through the values, in a width × height box: a 2-unit margin keeps
     * the stroke inside, and equal values draw a line in the middle.
     *
     * @param list<float> $values
     *
     * @return list<string> "x,y" pairs
     */
    public static function points(array $values, int $width, int $height): array
    {
        $min = min($values);
        $max = max($values);
        $count = count($values);
        $points = [];
        foreach ($values as $index => $value) {
            $x = $index * $width / ($count - 1);
            $y = $max === $min ? $height / 2 : $height - 2 - ($value - $min) / ($max - $min) * ($height - 4);
            $points[] = self::coordinate($x) . ',' . self::coordinate($y);
        }

        return $points;
    }

    /**
     * The name of a sparkline: the template with {label}, {count}, {first}, {last}, {min}, {max}.
     *
     * @param list<float> $values
     */
    public static function describe(string $template, string $label, array $values): string
    {
        return strtr($template, [
            '{label}' => $label,
            '{count}' => (string) count($values),
            '{first}' => self::number($values[0]),
            '{last}' => self::number($values[count($values) - 1]),
            '{min}' => self::number(min($values)),
            '{max}' => self::number(max($values)),
        ]);
    }

    /**
     * @param array<mixed> $values
     *
     * @return list<float>
     */
    public static function numbers(array $values): array
    {
        if (count($values) < 2) {
            throw new InvalidArgumentException('A sparkline needs two values or more.');
        }
        foreach ($values as $value) {
            if (!is_int($value) && !is_float($value)) {
                throw new InvalidArgumentException('A sparkline holds numbers.');
            }
        }

        return array_map('floatval', array_values($values));
    }

    private static function number(float $value): string
    {
        $text = number_format($value, 2, '.', ',');

        return str_contains($text, '.') ? rtrim(rtrim($text, '0'), '.') : $text;
    }

    private static function coordinate(float $value): string
    {
        return rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
    }
}
