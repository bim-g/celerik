# Gauges and sparklines

A value on a scale, and small charts the size of a word, drawn by ECharts (as SVG, in the chunk of the pages that show them). The CPU and memory gauges below are live: they load their value again every few seconds.

For several values side by side or ECharts' own gauge options, see the [chart's gauge](./chart#gauges-and-live-data).

<Demo name="gauge" :min-height="640" />

<<< @/demos/gauge.php

## Gauge

```php
use Caelrik\Ui\Components\Gauge;

Gauge::make('cpu')
    ->label('CPU')
    ->value(72)
    ->format('{value}%')                       // "{value} ms", "${value}"
    ->band(0, 60, 'success', 'Normal')
    ->band(60, 85, 'warning', 'High')
    ->band(85, 100, 'danger', 'Critical')
    ->target(90);

Gauge::make('quota')->label('Storage used')->value(1250)->range(0, 2000)->format('{value} GB')->linear();
```

- **A dial with a needle** (default): the bands on a thin outer ring, the value's ring in its band's color, the value and the band's name written under the needle. The number moves to each new value.
- **`range($min, $max)`**: the scale, 0 to 100 by default. A value outside it fills the gauge to its end, and its text still gives the real value.
- **`band($from, $to, $color, $label)`**: colored ranges, drawn along the scale. The value takes its band's color, and the band's name is written under it.
- **`target($value)`**: a mark across the scale.
- **`linear()`**: a bar with the label and the value above it, the bands as a stripe over it, instead of a dial.
- **`format()`**, **`decimals()`**: how numbers are written; by default up to 2 decimals, with thousands separators.
- **`size()`** (`sm`, `md`, `lg`), **`color()`** (the value's color outside the bands), **`scale(false)`** hides the minimum and maximum (a small dial has no room for them).
- **`labels(['target' => 'objectif {target}'])`** translates the target's text.

### Live values

```php
Gauge::make('cpu')->label('CPU')->value(72)->format('{value}%')
    ->url('/stats/cpu')       // {"value": 81}
    ->refresh(5);             // every 5 seconds, not while the page is hidden
```

```js
Caelrik.updateChart('cpu', 81);   // from the page's own script: a WebSocket, a form...
```

The value given in PHP is the first one. At each new value the needle and the number move to it (at once when the user asked for less motion), and the meter's value text follows: it is not announced, as a value that changes every few seconds would interrupt screen readers all the time.

### Accessibility

- **A meter** (`role="meter"`) named by its visible label, with `aria-valuemin`, `aria-valuemax`, `aria-valuenow` and a value text that says it all: "72%, High, target 90%".
- **Not by color alone**: the band's name is written next to the value.
- **Without JavaScript**, the value and its band are written in the gauge's place.
- **Colors keep 3:1** against the page and the track (warning and info use darker shades), in both color modes; they follow the page when it changes mode. In forced-colors mode the drawing keeps its colors, in a frame.

## Sparkline

```php
use Caelrik\Ui\Components\Sparkline;

Sparkline::make()->label('Revenue')->values([8, 9, 12, 11, 14, 13, 16])->type('area')->markLast();
Sparkline::make()->label('Profit')->values([3, -2, 0, 5])->type('bar')->color('success');
Sparkline::make()->values([120, 140, 90])->decorative();   // next to the written values
```

- **Types**: `line` (default), `area`, `bar` (from zero: negative values are outlined bars below the line).
- **Sizes**: `sm`, `md`, `lg`. It scales with the text around it, so it fits in a sentence, a table cell or a record view.
- **Hovering it** shows each value.
- **New values** from the page's script: `Caelrik.updateChart('visits', [120, 140, 90, 160])`; its name follows.
- **An image named after its values' range**: "Revenue, last 7 values: from 8 to 16, lowest 8, highest 16." `labels(['name' => …])` translates it (`{label}`, `{count}`, `{first}`, `{last}`, `{min}`, `{max}`).
- **`decorative()`** hides it from screen readers when the values are written next to it.
- [Stat tiles](./stats) show one too: `Stat::sparkline()` is a sparkline the width of the tile, with the id `{stat id}-sparkline`.
