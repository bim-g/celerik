<?php

declare(strict_types=1);

namespace Caelrik\Ui\Components;

use Caelrik\Ui\Component;
use Caelrik\Ui\Support\Html;
use InvalidArgumentException;
use LogicException;

/**
 * A gauge: a value on a scale, as a dial with a needle (default) or a bar, drawn by ECharts. It
 * is a meter (role="meter") named by its label, whose value text gives the value, its band and
 * the target ("72%, High, target 90%"); without JavaScript, the value and its band are written.
 * - url() and refresh(): live values from an endpoint; Caelrik.updateChart(id, 81) from a script.
 * - band(): colored ranges of the scale; the value takes its band's color, and the band's name
 *   is written next to the value, so the color is never the only sign.
 * - target(): a mark across the scale.
 *
 *     Gauge::make('cpu')->label('CPU')->value(72)->format('{value}%')
 *         ->band(0, 60, 'success', 'Normal')->band(60, 85, 'warning', 'High')->band(85, 100, 'danger', 'Critical')
 *         ->target(90);
 */
final class Gauge extends Component
{
    public const SHAPES = ['arc', 'linear'];
    public const SIZES = ['sm', 'md', 'lg'];
    public const COLORS = ['primary', 'secondary', 'success', 'danger', 'warning', 'info'];
    public const LABELS = ['target' => 'target {target}'];

    private string $label = '';
    private ?float $value = null;
    private float $min = 0.0;
    private float $max = 100.0;
    private ?float $target = null;
    private string $format = '{value}';
    private ?int $decimals = null;
    private string $shape = 'arc';
    private string $size = 'md';
    private string $color = 'primary';
    private bool $scale = true;
    private ?string $url = null;
    private ?int $refresh = null;

    /** @var list<array{from: float, to: float, color: string, label: ?string}> */
    private array $bands = [];

    /** @var array<string, string> */
    private array $labels = self::LABELS;

    public static function name(): string
    {
        return 'gauge';
    }

    public function label(string $label): self
    {
        $this->label = $label;

        return $this;
    }

    public function value(int|float $value): self
    {
        $this->value = (float) $value;

        return $this;
    }

    /**
     * The scale, 0 to 100 by default.
     */
    public function range(int|float $min, int|float $max): self
    {
        if ($max <= $min) {
            throw new InvalidArgumentException('A gauge\'s maximum is above its minimum.');
        }
        $this->min = (float) $min;
        $this->max = (float) $max;

        return $this;
    }

    public function target(int|float|null $target): self
    {
        $this->target = $target === null ? null : (float) $target;

        return $this;
    }

    /**
     * How numbers are written: "{value}%", "${value}", "{value} ms". "{value}" by default.
     */
    public function format(string $format): self
    {
        if (!str_contains($format, '{value}')) {
            throw new InvalidArgumentException('A gauge format contains {value}.');
        }
        $this->format = $format;

        return $this;
    }

    /**
     * Decimals shown (0 to 4); by default up to 2, without trailing zeros.
     */
    public function decimals(?int $decimals): self
    {
        if ($decimals !== null && ($decimals < 0 || $decimals > 4)) {
            throw new InvalidArgumentException('A gauge shows 0 to 4 decimals.');
        }
        $this->decimals = $decimals;

        return $this;
    }

    /**
     * A colored range of the scale, named for the value text ("High").
     */
    public function band(int|float $from, int|float $to, string $color, ?string $label = null): self
    {
        if ($to <= $from) {
            throw new InvalidArgumentException('A gauge band ends after it starts.');
        }
        $this->bands[] = [
            'from' => (float) $from,
            'to' => (float) $to,
            'color' => self::checkColor($color),
            'label' => $label,
        ];

        return $this;
    }

    /**
     * arc (a dial with a needle, default) or linear (a bar).
     */
    public function shape(string $shape): self
    {
        if (!in_array($shape, self::SHAPES, true)) {
            throw new InvalidArgumentException(sprintf('Unknown gauge shape "%s".', $shape));
        }
        $this->shape = $shape;

        return $this;
    }

    public function linear(bool $linear = true): self
    {
        return $this->shape($linear ? 'linear' : 'arc');
    }

    public function size(string $size): self
    {
        if (!in_array($size, self::SIZES, true)) {
            throw new InvalidArgumentException(sprintf('Unknown gauge size "%s".', $size));
        }
        $this->size = $size;

        return $this;
    }

    /**
     * The value's color outside the bands: primary by default.
     */
    public function color(string $color): self
    {
        $this->color = self::checkColor($color);

        return $this;
    }

    /**
     * The minimum and maximum written at the ends of the scale (shown by default).
     */
    public function scale(bool $scale = true): self
    {
        $this->scale = $scale;

        return $this;
    }

    /**
     * @param array<string, string> $labels
     */
    public function labels(array $labels): self
    {
        foreach ($labels as $key => $text) {
            if (!array_key_exists($key, self::LABELS)) {
                throw new InvalidArgumentException(sprintf('Unknown gauge label "%s".', $key));
            }
            $this->labels[$key] = $text;
        }

        return $this;
    }

    /**
     * Loads the value from this endpoint, which answers `{"value": 81}`; with refresh(), again
     * every few seconds. The value given here is the first one.
     */
    public function url(string $url): self
    {
        $this->url = $url;

        return $this;
    }

    /**
     * Loads the value again from url() every $seconds, not while the page is hidden.
     */
    public function refresh(int $seconds): self
    {
        if ($seconds < 1) {
            throw new InvalidArgumentException('A gauge refreshes every second at most.');
        }
        $this->refresh = $seconds;

        return $this;
    }

    public function toArray(): array
    {
        return array_filter([
            'value' => $this->value,
            'min' => $this->min,
            'max' => $this->max,
            'target' => $this->target,
            'format' => $this->format,
            'decimals' => $this->decimals,
            'shape' => $this->shape,
            'size' => $this->size,
            'color' => $this->color,
            'scale' => $this->scale,
            'bands' => $this->bands,
            'labels' => $this->labels,
            'url' => $this->url,
            'refresh' => $this->refresh,
        ], static fn (mixed $value): bool => $value !== null && $value !== []);
    }

    public function render(): string
    {
        if (trim($this->label) === '') {
            throw new LogicException(sprintf('Gauge "%s" needs a label.', $this->id));
        }
        if ($this->value === null) {
            throw new LogicException(sprintf('Gauge "%s" needs a value.', $this->id));
        }
        if ($this->refresh !== null && $this->url === null) {
            throw new LogicException(sprintf('Gauge "%s": refresh() needs url().', $this->id));
        }
        $band = null;
        foreach ($this->bands as $candidate) {
            if ($this->value >= $candidate['from'] && $this->value <= $candidate['to']) {
                $band = $candidate;
                break;
            }
        }
        $value = $this->text($this->value);
        $valueText = implode(', ', array_filter([
            $value,
            $band['label'] ?? null,
            $this->target === null ? null : strtr($this->labels['target'], ['{target}' => $this->text($this->target)]),
        ], static fn (?string $part): bool => $part !== null && $part !== ''));

        $labelId = $this->id . '-label';
        $label = Html::tag('p', ['class' => 'caelrik-gauge-label', 'id' => $labelId], Html::escape($this->label));
        // ECharts draws the gauge in the meter, which says it all to screen readers.
        $meter = Html::tag('div', [
            'class' => 'caelrik-gauge-meter',
            'role' => 'meter',
            'aria-labelledby' => $labelId,
            'aria-valuemin' => self::number($this->min),
            'aria-valuemax' => self::number($this->max),
            'aria-valuenow' => self::number($this->clamp($this->value)),
            'aria-valuetext' => $valueText,
        ], Html::tag('div', ['class' => 'caelrik-gauge-chart', 'aria-hidden' => 'true'], ''));
        // The value and its band, written: what shows without JavaScript, and a bar's reading.
        $reading = Html::tag(
            'p',
            ['class' => 'caelrik-gauge-reading', 'aria-hidden' => 'true'],
            Html::tag('span', ['class' => 'caelrik-gauge-value'], Html::escape($value))
            . Html::tag('span', ['class' => 'caelrik-gauge-band'], Html::escape($band['label'] ?? '')),
        );

        $inner = $this->shape === 'arc'
            ? $label . $meter . $reading
            : Html::tag('div', ['class' => 'caelrik-gauge-head'], $label . $reading) . $meter;

        return Html::tag('div', $this->rootAttributes([
            'caelrik-gauge',
            'caelrik-gauge-' . $this->shape,
            'caelrik-gauge-' . $this->size,
        ]), $inner);
    }

    private function clamp(float $value): float
    {
        return max($this->min, min($this->max, $value));
    }

    private function text(float $value): string
    {
        $number = $this->decimals === null
            ? self::number($value, true)
            : number_format($value, $this->decimals, '.', ',');

        return strtr($this->format, ['{value}' => $number]);
    }

    private static function checkColor(string $color): string
    {
        if (!in_array($color, self::COLORS, true)) {
            throw new InvalidArgumentException(sprintf('Unknown gauge color "%s".', $color));
        }

        return $color;
    }

    private static function number(float $value, bool $thousands = false): string
    {
        $text = number_format($value, 2, '.', $thousands ? ',' : '');

        return str_contains($text, '.') ? rtrim(rtrim($text, '0'), '.') : $text;
    }
}
