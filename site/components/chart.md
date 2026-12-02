# Chart

Charts on [Apache ECharts 6](https://echarts.apache.org/), with a data table as their text alternative. Colors follow Bootstrap and the color mode, or an [ECharts theme](#themes).

<Demo name="chart" :min-height="360" />

<<< @/demos/chart.php

## Data

```php
// Embedded
Chart::make('sales')->type('bar')->title('Sales')->labels(['Jan', 'Feb'])->dataset('2026', [120, 190]);

// From rows (an Eloquent or Doctrine result as arrays): one dataset per series
Chart::make('sales')->type('line')->title('Sales')->fromRows($rows, 'month', ['revenue' => 'Revenue', 'costs' => 'Costs']);

// From an endpoint answering {"data": {"labels": [...], "datasets": [...]}}
Chart::make('signups')->type('bar')->title('Sign-ups')->url('/stats/signups');
```

The endpoint answers `{"data": $chart->toData()}`, built with the same `labels()` and `dataset()` or `fromRows()`.

## Options

| Method | Use |
|---|---|
| `type($type)` | `line` (default), `bar`, `pie`, `doughnut`, `radar`, `polarArea` (a rose: equal angles, the radius shows the value), `scatter` or `bubble`. |
| `title($title, $visible = true)` | The chart's accessible name; shown above the chart unless `$visible` is false. Always set one. |
| `labels([...])`, `dataset($label, $data, $options = [])` | Embedded data. `$options` are [ECharts series options](https://echarts.apache.org/en/option.html#series), merged into the series the dataset becomes: `smooth`, `stack`, `areaStyle`, `itemStyle`, `markLine`… |
| `fromRows($rows, $labelField, $series)` | Labels and datasets from rows. |
| `url($url)` | Loads the data from an endpoint. |
| `height($pixels)` | A fixed height. Without it the chart is twice as wide as high, or square for pie, doughnut, polar area and radar charts. |
| `patterns($enabled = true)` | Tells series apart without color: a symbol and line dash per series on line, radar and scatter charts (on by default), fill patterns on bars and slices. |
| `theme($theme, $dark = null)` | An ECharts theme instead of the page's colors, and one for dark mode (see [Themes](#themes)). |
| `renderer('svg')` | `svg` (default: sharp at any zoom and in print) or `canvas` (faster with many thousands of points). |
| `options([...])` | The [ECharts option](https://echarts.apache.org/en/option.html), merged last: it wins over what Caelrik builds. Objects are merged, arrays replace. |

```php
Chart::make('revenue')
    ->type('line')
    ->title('Revenue')
    ->labels($months)
    ->dataset('2026', $revenue, ['smooth' => true, 'areaStyle' => ['opacity' => 0.15]])
    ->dataset('Target', $target, ['lineStyle' => ['type' => 'dashed'], 'markLine' => ['data' => [['type' => 'average']]]])
    ->options([
        'yAxis' => ['name' => 'Euros', 'minInterval' => 1],
        'legend' => ['top' => 'bottom'],
        'dataZoom' => [['type' => 'inside'], ['type' => 'slider']],
        'toolbox' => ['feature' => ['saveAsImage' => []]],
    ]);
```

## More chart types

<Demo name="chart-more" :min-height="1000" />

<<< @/demos/chart-more.php

Through `options()`, a chart can be any of these ECharts series: `heatmap`, `treemap`, `sunburst`, `funnel`, `sankey`, `candlestick`, `boxplot` and `gauge`, with the `dataZoom`, `visualMap`, `toolbox`, `calendar`, `dataset`, `polar`, `markLine`, `markPoint` and `markArea` components. Give the series in `options()`: Caelrik then keeps your series and axes, and adds the page's colors, the title, the tooltip and the accessibility settings.

```php
Chart::make('busy')
    ->title('Busy hours')
    ->height(300)
    ->options([
        'xAxis' => ['type' => 'category', 'data' => ['Mon', 'Tue', 'Wed']],
        'yAxis' => ['type' => 'category', 'data' => ['9h', '12h', '15h']],
        'visualMap' => ['min' => 0, 'max' => 10, 'orient' => 'horizontal', 'left' => 'center', 'bottom' => 0],
        'grid' => ['bottom' => 64],
        'series' => [['type' => 'heatmap', 'name' => 'Visits', 'data' => [[0, 0, 5], [1, 1, 9], [2, 2, 2]]]],
    ]);
```

These types and components are in a second chunk (about 95 KB gzipped), which only the charts that use them load. A chart of the types above, without them, loads the chart chunk alone (about 215 KB gzipped). 3D charts, maps of countries (which need your own GeoJSON) and graph layouts are not bundled.

A chart drawn from its own series has no automatic data table: add a table of the same numbers to the page (it can be `visually-hidden`), as the text alternative.

## Gauges and live data

A gauge is ECharts' own: a value on a dial, with its needle, its scale and a moving number. `refresh()` loads the chart's data again every few seconds from `url()`: the dial moves to each new value, and the data table follows. This one is answered by the documentation itself.

<Demo name="chart-gauge" :min-height="340" />

<<< @/demos/chart-gauge.php

```php
Chart::make('cpu')->type('gauge')->title('CPU load', true)
    ->labels(['CPU'])                                   // the value's name, under it
    ->dataset('Load', [72], [                           // its first value, and ECharts' gauge options
        'min' => 0, 'max' => 100,
        'detail' => ['formatter' => '{value}%'],
    ])
    ->url('/stats/cpu')                                 // {"data": {"labels": ["CPU"], "datasets": [{"label": "Load", "data": [81]}]}}
    ->refresh(5);                                       // every 5 seconds, not while the page is hidden
```

- **One gauge per dataset**, side by side, each named by its label. A dataset's third argument is ECharts' gauge series options (`min`, `max`, `startAngle`, `detail`, `pointer`, `progress`, `axisLine`...): they stay when new data arrives.
- **With `url()`**, the datasets given in PHP are the first values (and the data table's), until the endpoint answers.
- **From your own script** (a WebSocket, a form): `Caelrik.updateChart('cpu', {labels: ['CPU'], datasets: [{label: 'Load', data: [81]}]})`. Any chart takes new data this way.
- The new value is animated, unless the user asked for less motion. Each new value is in the data table (for screen readers), but not announced: a value that changes every few seconds would interrupt them all the time.
- Without JavaScript, a gauge chart is its data table only. For a single value with colored bands, a target, a bar shape and a `meter` that says them, use the [Gauge component](./gauge): ECharts draws it too, and it is live the same way.

## Themes

Without a theme, charts use Caelrik's palette (`--caelrik-chart-1` to `6`), Bootstrap's text and grid colors and the page's font, in light and dark mode. `theme()` uses an ECharts theme instead:

```php
// A theme ECharts ships, by name
Chart::make('visits')->theme('vintage');

// One for light mode, one for dark mode (data-bs-theme="dark")
Chart::make('visits')->theme('macarons', 'dark');

// Your own: a JSON file from the ECharts Theme Builder
Chart::make('visits')->theme(json_decode(file_get_contents(__DIR__ . '/brand-theme.json'), true));

// A theme the page registers once, used by name
Chart::make('visits')->theme('brand');
```

```js
// Before or after the charts load: they pick it up when they start.
Caelrik.registerChartTheme('brand', { color: ['#0b5394', '#e69138', '#6aa84f'], backgroundColor: 'transparent' });
```

- **The themes ECharts ships**: `Chart::themes()` lists them: `azul`, `bee-inspired`, `blue`, `caravan`, `carp`, `cool`, `dark`, `dark-blue`, `dark-bold`, `dark-digerati`, `dark-fresh-cut`, `dark-mushroom`, `eduardo`, `forest`, `fresh-cut`, `fruit`, `gray`, `green`, `helianthus`, `infographic`, `inspired`, `jazz`, `london`, `macarons`, `macarons2`, `mint`, `rainbow`, `red`, `red-velvet`, `roma`, `royal`, `sakura`, `shine`, `tech-blue`, `v5` and `vintage`. Each is a small chunk (under 2 KB), loaded only by the charts that use it.
- **Your own theme**: design it with the [ECharts Theme Builder](https://echarts.apache.org/en/theme-builder.html) and download it as JSON. Its export (`{"version": 1, "themeName": ..., "theme": {...}}`) and a plain theme object are both read.
- **Contrast**: Caelrik's own colors are checked for contrast in light and dark mode. ECharts' themes are not: check yours, especially its text and axis colors, and use a light theme in light mode and a dark one in dark mode.
- An unknown name falls back to Caelrik's colors, with a warning in the console.

## The ECharts instance

Once the chart is ready, its ECharts instance is on its element: `document.getElementById('revenue').caelrik`, e.g. `.getOption()`, `.setOption({...})`, `.dispatchAction({...})` or `.on('click', handler)`. The element also fires `caelrik:ready` with the instance in `event.detail.instance`.

## Accessibility

- The chart is an image named by its title (`role="img"`), and a visually hidden data table holds the same numbers, also built for data loaded from `url()`.
- Series can be told apart without color (WCAG 1.4.1): each line has its own symbol and dash, in the legend too, and `patterns()` fills bars and slices with patterns.
- No animation when the user asks for reduced motion.
- The tooltip is drawn by ECharts, not as HTML, so it works under a strict Content Security Policy (`style-src 'self'`).
- Neither the chart nor its tooltip can be explored with the keyboard: the data table is how keyboard and screen reader users read the values.
