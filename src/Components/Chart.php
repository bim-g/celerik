<?php

declare(strict_types=1);

namespace Caelrik\Ui\Components;

use Caelrik\Ui\Component;
use Caelrik\Ui\Support\Arr;
use Caelrik\Ui\Support\Html;
use InvalidArgumentException;
use LogicException;

/**
 * Chart backed by Apache ECharts.
 *
 * Data is either embedded (labels() + dataset(), or fromRows()) or loaded from an
 * endpoint with url(); the endpoint returns `{"data": $chart->toData()}`. With refresh(),
 * it is loaded again every few seconds; Caelrik.updateChart() gives it new data from the
 * page's own script. The type gauge is ECharts' gauge: a value on a dial.
 * A visually hidden data table is rendered as the text alternative (WCAG 1.1.1).
 * Colors follow Bootstrap and the color mode, or an ECharts theme (theme()).
 */
final class Chart extends Component
{
    public const TYPES = ['line', 'bar', 'pie', 'doughnut', 'radar', 'polarArea', 'scatter', 'bubble', 'gauge'];

    public const RENDERERS = ['svg', 'canvas'];

    /** The themes ECharts ships (node_modules/echarts/theme), bundled one chunk each. */
    private const BUILT_IN_THEMES = [
        'azul', 'bee-inspired', 'blue', 'caravan', 'carp', 'cool', 'dark', 'dark-blue', 'dark-bold',
        'dark-digerati', 'dark-fresh-cut', 'dark-mushroom', 'eduardo', 'forest', 'fresh-cut', 'fruit', 'gray',
        'green', 'helianthus', 'infographic', 'inspired', 'jazz', 'london', 'macarons', 'macarons2', 'mint',
        'rainbow', 'red', 'red-velvet', 'roma', 'royal', 'sakura', 'shine', 'tech-blue', 'v5', 'vintage',
    ];

    private string $type = 'line';

    /** @var list<string|int|float> */
    private array $labels = [];

    /** @var list<array<string, mixed>> */
    private array $datasets = [];

    private ?string $url = null;

    private ?int $refresh = null;

    private string $title = 'Chart';

    private bool $showTitle = false;

    private ?int $height = null;

    private ?bool $patterns = null;

    /** @var string|array<string, mixed>|null */
    private string|array|null $theme = null;

    /** @var string|array<string, mixed>|null */
    private string|array|null $darkTheme = null;

    private string $renderer = 'svg';

    public static function name(): string
    {
        return 'chart';
    }

    public function type(string $type): self
    {
        if (!in_array($type, self::TYPES, true)) {
            throw new InvalidArgumentException(sprintf(
                'Unsupported chart type "%s". Supported: %s.',
                $type,
                implode(', ', self::TYPES),
            ));
        }

        $this->type = $type;

        return $this;
    }

    /**
     * @param list<string|int|float> $labels
     */
    public function labels(array $labels): self
    {
        $this->labels = array_values($labels);

        return $this;
    }

    /**
     * @param list<int|float|null|array<string, int|float>> $data
     * @param array<string, mixed> $options ECharts series options (smooth, areaStyle, itemStyle, stack...),
     *                                      merged into the series this dataset becomes.
     */
    public function dataset(string $label, array $data, array $options = []): self
    {
        $this->datasets[] = ['label' => $label, 'data' => array_values($data)] + $options;

        return $this;
    }

    /**
     * Builds labels and datasets from rows, e.g. an Eloquent or Doctrine result as arrays.
     *
     * @param iterable<array<string, mixed>> $rows
     * @param array<string, string> $series field => dataset label
     */
    public function fromRows(iterable $rows, string $labelField, array $series): self
    {
        $labels = [];
        $values = array_fill_keys(array_keys($series), []);

        foreach ($rows as $row) {
            $labels[] = Arr::toText(Arr::get($row, $labelField));

            foreach (array_keys($series) as $field) {
                $value = Arr::get($row, $field);
                $values[$field][] = is_numeric($value) ? $value + 0 : null;
            }
        }

        $this->labels = $labels;
        $this->datasets = [];

        foreach ($series as $field => $label) {
            $this->dataset($label, $values[$field]);
        }

        return $this;
    }

    public function url(string $url): self
    {
        $this->url = $url;

        return $this;
    }

    /**
     * Loads the data again from url() every $seconds (not while the page is hidden), for live
     * figures: the chart moves to the new values and its data table follows. A dataset's own
     * options (dataset()'s third argument: a gauge's min, max, format...) are kept.
     */
    public function refresh(int $seconds): self
    {
        if ($seconds < 1) {
            throw new InvalidArgumentException('A chart refreshes every second at most.');
        }
        $this->refresh = $seconds;

        return $this;
    }

    /**
     * Accessible name of the chart. Also shown above the chart when $visible is true.
     */
    public function title(string $title, bool $visible = true): self
    {
        $this->title = $title;
        $this->showTitle = $visible;

        return $this;
    }

    /**
     * Fixed height in pixels. Without it the chart is twice as wide as high (square for pie,
     * doughnut, polar area and radar charts).
     */
    public function height(int $height): self
    {
        if ($height < 1) {
            throw new InvalidArgumentException('Chart height must be positive.');
        }

        $this->height = $height;

        return $this;
    }

    /**
     * Gives each series its own point shape and line dash, shown in the legend too, so series
     * can be told apart without color (WCAG 1.4.1). On by default for line, radar and
     * scatter charts; on other charts it fills bars and slices with patterns (decals).
     * Options set per dataset are kept.
     */
    public function patterns(bool $enabled = true): self
    {
        $this->patterns = $enabled;

        return $this;
    }

    /**
     * An ECharts theme instead of the colors of Bootstrap and the color mode:
     * - the name of a theme ECharts ships: 'vintage', 'macarons', 'dark', 'shine'...
     *   (see self::themes() for the list), loaded only when a chart uses it;
     * - the name of a theme the page registers: Caelrik.registerChartTheme('brand', {...});
     * - a theme as an array, e.g. a JSON file from the ECharts Theme Builder:
     *   json_decode(file_get_contents('brand.json'), true).
     *
     * `$dark` is used instead when the page is in dark mode (data-bs-theme="dark").
     *
     * @param string|array<string, mixed> $theme
     * @param string|array<string, mixed>|null $dark
     */
    public function theme(string|array $theme, string|array|null $dark = null): self
    {
        $this->theme = self::checkTheme($theme);
        $this->darkTheme = $dark === null ? null : self::checkTheme($dark);

        return $this;
    }

    /**
     * Draws the chart as SVG (the default: sharp at any zoom, and in print) or on a canvas
     * (faster with many thousands of points).
     */
    public function renderer(string $renderer): self
    {
        if (!in_array($renderer, self::RENDERERS, true)) {
            throw new InvalidArgumentException(sprintf(
                'Unsupported chart renderer "%s". Supported: %s.',
                $renderer,
                implode(', ', self::RENDERERS),
            ));
        }
        $this->renderer = $renderer;

        return $this;
    }

    /**
     * The names of the themes ECharts ships, for theme().
     *
     * @return list<string>
     */
    public static function themes(): array
    {
        return self::BUILT_IN_THEMES;
    }

    /**
     * @return array{labels: list<string|int|float>, datasets: list<array<string, mixed>>}
     */
    public function toData(): array
    {
        return ['labels' => $this->labels, 'datasets' => $this->datasets];
    }

    public function toArray(): array
    {
        return array_filter([
            'type' => $this->type,
            // With url(), the datasets given here are the first values, and their options stay.
            'data' => $this->url === null || $this->datasets !== [] ? $this->toData() : null,
            'url' => $this->url,
            'refresh' => $this->refresh,
            'title' => $this->showTitle ? $this->title : null,
            'height' => $this->height,
            'patterns' => $this->patterns,
            'theme' => $this->theme === null ? null : array_filter(
                ['light' => $this->theme, 'dark' => $this->darkTheme],
                static fn (mixed $value): bool => $value !== null,
            ),
            'renderer' => $this->renderer === 'svg' ? null : $this->renderer,
            'options' => $this->options,
        ], static fn (mixed $value): bool => $value !== null && $value !== []);
    }

    public function render(): string
    {
        if ($this->refresh !== null && $this->url === null) {
            throw new LogicException(sprintf('Chart "%s": refresh() needs url().', $this->id));
        }
        $surface = Html::tag('div', [
            'class' => 'caelrik-chart__surface',
            'role' => 'img',
            'aria-label' => $this->title,
        ], '');

        return Html::tag(
            'figure',
            $this->rootAttributes(['caelrik-chart']),
            Html::tag('div', ['class' => 'caelrik-chart__canvas'], $surface) . $this->dataTable(),
        );
    }

    /**
     * @param string|array<string, mixed> $theme
     * @return string|array<string, mixed>
     */
    private static function checkTheme(string|array $theme): string|array
    {
        if (is_string($theme) && preg_match('/^[A-Za-z0-9][A-Za-z0-9_-]*$/', $theme) !== 1) {
            throw new InvalidArgumentException(sprintf(
                'Invalid chart theme name "%s": use letters, digits, "-" and "_".',
                $theme,
            ));
        }
        if (is_array($theme) && $theme === []) {
            throw new InvalidArgumentException('A chart theme array cannot be empty.');
        }

        return $theme;
    }

    /**
     * Text alternative for screen readers, from the datasets given here. Charts loaded from a
     * URL get theirs (again) from the JS wrapper.
     */
    private function dataTable(): string
    {
        if ($this->datasets === []) {
            return '';
        }

        $headers = Html::tag('th', ['scope' => 'col'], '');
        foreach ($this->datasets as $dataset) {
            $headers .= Html::tag('th', ['scope' => 'col'], Html::escape((string) $dataset['label']));
        }

        $body = '';
        foreach ($this->labels as $index => $label) {
            $cells = Html::tag('th', ['scope' => 'row'], Html::escape($label));
            foreach ($this->datasets as $dataset) {
                $cells .= Html::tag('td', [], Html::escape(Arr::toText($dataset['data'][$index] ?? null)));
            }
            $body .= Html::tag('tr', [], $cells);
        }

        // A table cannot be shrunk to Bootstrap's 1px: a long one would make the page taller.
        // The div around it can.
        return Html::tag('div', ['class' => 'visually-hidden caelrik-chart__data'], Html::tag(
            'table',
            [],
            Html::tag('caption', [], Html::escape($this->title))
                . Html::tag('thead', [], Html::tag('tr', [], $headers))
                . Html::tag('tbody', [], $body),
        ));
    }
}
