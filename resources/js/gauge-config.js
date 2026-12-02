// Gauges (Components\Gauge) and sparklines (Components\Sparkline) as ECharts options. No
// ECharts in this module: gauge.js and sparkline.js draw them, and the tests read the options.

export const COLORS = ['primary', 'secondary', 'success', 'danger', 'warning', 'info'];

// The sizes of a dial: its ring, its needle and its value.
const DIAL = {
  sm: { ring: 8, needle: 3, value: 15, band: 10 },
  md: { ring: 12, needle: 4, value: 20, band: 12 },
  lg: { ring: 16, needle: 5, value: 28, band: 14 },
};

// The height of a bar, in pixels (its bands are a stripe above it).
const BAR = { sm: 8, md: 12, lg: 18 };
const STRIPE = 3;

// Numbers as PHP writes them: thousands separators, up to 2 decimals (or exactly `decimals`).
export function formatNumber(value, decimals = null) {
  return new Intl.NumberFormat('en-US', {
    minimumFractionDigits: decimals ?? 0,
    maximumFractionDigits: decimals ?? 2,
  }).format(value);
}

export function gaugeText(options, value) {
  return (options.format ?? '{value}').replace('{value}', formatNumber(value, options.decimals ?? null));
}

export function clampValue(options, value) {
  return Math.max(options.min ?? 0, Math.min(options.max ?? 100, value));
}

// The band a value is in: the first that holds it, ends included.
export function bandOf(options, value) {
  return (options.bands ?? []).find((band) => value >= band.from && value <= band.to) ?? null;
}

// What the meter says: "72%, High, target 90%".
export function gaugeValueText(options, value) {
  const target = options.target ?? null;
  return [
    gaugeText(options, value),
    bandOf(options, value)?.label,
    target === null ? null : (options.labels?.target ?? 'target {target}').replace('{target}', gaugeText(options, target)),
  ].filter((part) => part !== null && part !== undefined && part !== '').join(', ');
}

// aria-valuenow: the value in the scale, without separators.
export function meterNumber(options, value) {
  return String(Math.round(clampValue(options, value) * 100) / 100);
}

// The page's colors for gauges (the CSS custom properties of .caelrik-gauge).
export function readGaugeColors(element) {
  const style = getComputedStyle(element);
  const read = (name) => style.getPropertyValue(name).trim();
  return {
    ...Object.fromEntries(COLORS.map((color) => [color, read(`--caelrik-gauge-${color}`)])),
    track: read('--caelrik-gauge-track'),
    target: read('--caelrik-gauge-target'),
    text: read('--bs-secondary-color'),
    title: read('--bs-body-color'),
    font: read('--bs-body-font-family'),
  };
}

// The bands as the color stops of a ring: [[fraction, color], ...], the track between them.
export function bandStops(options, colors) {
  const min = options.min ?? 0;
  const span = (options.max ?? 100) - min;
  const fraction = (value) => (clampValue(options, value) - min) / span;
  const stops = [];
  let at = 0;
  [...(options.bands ?? [])].sort((a, b) => a.from - b.from).forEach((band) => {
    const from = fraction(band.from);
    const to = fraction(band.to);
    if (from > at) {
      stops.push([from, colors.track]);
    }
    if (to > at) {
      stops.push([to, colors[band.color]]);
      at = to;
    }
  });
  if (at < 1) {
    stops.push([1, colors.track]);
  }
  return stops;
}

// A dial: the bands on a thin outer ring, the value on the inner one with a needle, and the
// target as a mark across the ring. The number moves to each new value.
function dialOption(options, value, colors, reducedMotion) {
  const size = DIAL[options.size ?? 'md'] ?? DIAL.md;
  const min = options.min ?? 0;
  const max = options.max ?? 100;
  const shown = clampValue(options, value);
  const color = colors[bandOf(options, value)?.color ?? options.color ?? 'primary'];
  const bands = (options.bands ?? []).length > 0;
  const common = {
    type: 'gauge',
    min,
    max,
    startAngle: 180,
    endAngle: 0,
    center: ['50%', '68%'],
    radius: '110%',
    splitNumber: 1,
    axisTick: { show: false },
    splitLine: { show: false },
    title: { show: false },
  };
  // The number of the value the gauge moves to, and the real value at the end (above the
  // maximum, the needle stops at the end and the text says the real value).
  const text = (current) => gaugeText(options, Math.abs(current - shown) < 1e-9 ? value : current);
  const series = [];
  if (bands) {
    series.push({
      ...common,
      id: 'bands',
      radius: '121%',
      silent: true,
      animation: false,
      axisLine: { lineStyle: { width: 4, color: bandStops(options, colors) } },
      pointer: { show: false },
      axisLabel: { show: false },
      detail: { show: false },
      data: [],
    });
  }
  series.push({
    ...common,
    id: 'value',
    animation: !reducedMotion,
    axisLine: { lineStyle: { width: size.ring, color: [[1, colors.track]] } },
    progress: { show: true, width: size.ring, itemStyle: { color } },
    pointer: { length: '62%', width: size.needle, itemStyle: { color: colors.title } },
    anchor: { show: true, size: size.needle * 3, itemStyle: { color: colors.title } },
    axisLabel: {
      // A small dial has no room for the scale's ends.
      show: (options.scale ?? true) && options.size !== 'sm',
      distance: 4,
      color: colors.text,
      fontSize: Math.max(10, size.band - 1),
      fontFamily: colors.font || undefined,
      formatter: (tick) => gaugeText(options, tick),
    },
    detail: {
      valueAnimation: !reducedMotion,
      offsetCenter: [0, '30%'],
      fontFamily: colors.font || undefined,
      formatter: (current) => {
        const band = bandOf(options, Math.abs(current - shown) < 1e-9 ? value : current);
        return band?.label ? `{value|${text(current)}}\n{band|${band.label}}` : `{value|${text(current)}}`;
      },
      rich: {
        value: { fontSize: size.value, fontWeight: 600, color: colors.title, lineHeight: size.value * 1.25 },
        band: { fontSize: size.band, color: colors.text, lineHeight: size.band * 1.3 },
      },
    },
    data: [{ value: shown }],
  });
  if (options.target !== undefined && options.target !== null) {
    series.push({
      ...common,
      id: 'target',
      silent: true,
      animation: false,
      axisLine: { show: false },
      axisLabel: { show: false },
      pointer: {
        icon: 'rect', width: 2, length: bands ? '34%' : '26%', offsetCenter: [0, '-78%'],
        itemStyle: { color: colors.target },
      },
      detail: { show: false },
      data: [{ value: clampValue(options, options.target) }],
    });
  }
  return { animation: !reducedMotion, series };
}

// A bar: the bands as a stripe above it, the target as a line across it.
function barOption(options, value, colors, reducedMotion) {
  const height = BAR[options.size ?? 'md'] ?? BAR.md;
  const min = options.min ?? 0;
  const max = options.max ?? 100;
  const color = colors[bandOf(options, value)?.color ?? options.color ?? 'primary'];
  const bands = options.bands ?? [];
  const top = bands.length > 0 ? STRIPE + 2 : 0;
  const axis = (index) => ({
    xAxis: { type: 'value', min, max, show: false, gridIndex: index },
    yAxis: { type: 'category', data: [''], show: false, gridIndex: index },
  });
  const grids = [{ left: 0, right: 0, top, height }];
  const axes = [axis(0)];
  const series = [{
    type: 'bar',
    id: 'value',
    barWidth: '100%',
    showBackground: true,
    backgroundStyle: { color: colors.track },
    itemStyle: { color },
    data: [clampValue(options, value)],
    markLine: options.target === undefined || options.target === null ? undefined : {
      silent: true,
      symbol: 'none',
      animation: false,
      label: { show: false },
      lineStyle: { color: colors.target, width: 2, type: 'solid' },
      data: [{ xAxis: clampValue(options, options.target) }],
    },
  }];
  if (bands.length > 0) {
    grids.push({ left: 0, right: 0, top: 0, height: STRIPE });
    axes.push(axis(1));
    series.push({
      type: 'bar',
      id: 'bands',
      xAxisIndex: 1,
      yAxisIndex: 1,
      silent: true,
      data: [],
      markArea: {
        silent: true,
        data: bands.map((band) => [
          { xAxis: clampValue(options, band.from), itemStyle: { color: colors[band.color] } },
          { xAxis: clampValue(options, band.to) },
        ]),
      },
    });
  }
  return {
    animation: !reducedMotion,
    grid: grids,
    xAxis: axes.map((pair) => pair.xAxis),
    yAxis: axes.map((pair) => pair.yAxis),
    series,
  };
}

export function buildGaugeOption(options, value, { colors, reducedMotion = false }) {
  return options.shape === 'linear'
    ? barOption(options, value, colors, reducedMotion)
    : dialOption(options, value, colors, reducedMotion);
}

// The height of a bar gauge's drawing, its stripe included.
export function barHeight(options) {
  return (BAR[options.size ?? 'md'] ?? BAR.md) + ((options.bands ?? []).length > 0 ? STRIPE + 2 : 0);
}

const escapeHtml = (text) => String(text).replace(/[&<>"']/g, (character) => `&#${character.charCodeAt(0)};`);

// A sparkline's name: "Revenue, last 7 values: from 8 to 16, lowest 8, highest 16."
export function describeSparkline(template, label, values) {
  return template
    .replaceAll('{label}', label)
    .replaceAll('{count}', String(values.length))
    .replaceAll('{first}', formatNumber(values[0]))
    .replaceAll('{last}', formatNumber(values[values.length - 1]))
    .replaceAll('{min}', formatNumber(Math.min(...values)))
    .replaceAll('{max}', formatNumber(Math.max(...values)));
}

// A sparkline: no axes, no grid; hovering it shows each value. Bars grow from zero, and
// negative ones are outlined.
export function buildSparklineOption(options, values, { color, reducedMotion = false }) {
  const type = options.type ?? 'line';
  const last = values.length - 1;
  const series = type === 'bar'
    ? {
      type: 'bar',
      barCategoryGap: '30%',
      data: values.map((value) => (value < 0
        ? { value, itemStyle: { color: 'transparent', borderColor: color, borderWidth: 1.5 } }
        : value)),
      itemStyle: { color },
    }
    : {
      type: 'line',
      data: values,
      color,
      lineStyle: { width: 2, color },
      showSymbol: true,
      symbol: (value, params) => (options.markLast && params.dataIndex === last ? 'circle' : 'none'),
      symbolSize: 5,
      itemStyle: { color },
      areaStyle: type === 'area' ? { color, opacity: 0.15 } : undefined,
    };
  return {
    animation: !reducedMotion,
    grid: { left: 3, right: 3, top: 3, bottom: 3 },
    xAxis: { type: 'category', show: false, boundaryGap: type === 'bar', data: values.map((value, index) => index + 1) },
    yAxis: { type: 'value', show: false, scale: type !== 'bar' },
    tooltip: {
      trigger: 'axis',
      appendTo: 'body',
      padding: [2, 6],
      textStyle: { fontSize: 12 },
      axisPointer: { type: type === 'bar' ? 'shadow' : 'line' },
      formatter: (params) => {
        const point = Array.isArray(params) ? params[0] : params;
        const number = formatNumber(typeof point.value === 'object' ? point.value.value : point.value);
        return options.label ? `${escapeHtml(options.label)}: ${number}` : number;
      },
    },
    series: [series],
  };
}
