import { deepMerge } from './core.js';

// Turns the PHP Chart's options ({type, data: {labels, datasets}, title, patterns...}) into an
// Apache ECharts option. Pure functions, so they are tested without ECharts.

// Symbols and line dashes that tell series apart without color (WCAG 1.4.1).
export const SYMBOLS = ['circle', 'triangle', 'rect', 'diamond', 'roundRect', 'pin', 'arrow'];
export const LINE_DASHES = ['solid', [6, 4], [2, 3], [10, 3, 2, 3], [12, 6], [4, 4, 1, 4], [1, 2]];
const PATTERN_TYPES = ['line', 'radar', 'scatter'];

// Charts drawn as slices of a circle: one ring per dataset.
const ROUND_TYPES = ['pie', 'doughnut', 'polarArea'];
// Charts on x and y axes; scatter and bubble plot numbers on both.
const AXIS_TYPES = ['line', 'bar', 'scatter', 'bubble'];
const POINT_TYPES = ['scatter', 'bubble'];

// The flat palette (caelrik.css: --caelrik-chart-1 to 6, light and dark) and the page's
// text, grid and font, read from the chart's element. Empty values are left out, so
// ECharts keeps its own.
export function readChartTheme(element) {
  const style = getComputedStyle(element);
  const read = (name) => style.getPropertyValue(name).trim();
  return {
    colors: [1, 2, 3, 4, 5, 6].map((index) => read(`--caelrik-chart-${index}`)).filter(Boolean),
    text: read('--bs-secondary-color'),
    title: read('--bs-body-color'),
    grid: read('--bs-border-color-translucent'),
    surface: read('--bs-body-bg'),
    font: read('--bs-body-font-family'),
  };
}

export function usesPatterns(options) {
  return options.patterns ?? PATTERN_TYPES.includes(options.type ?? 'line');
}

// A point of a scatter or bubble chart, {x, y, r} or [x, y, r], as ECharts reads it.
function point(value) {
  if (Array.isArray(value)) {
    return value;
  }
  if (value && typeof value === 'object') {
    return value.r === undefined ? [value.x, value.y] : [value.x, value.y, value.r];
  }
  return value;
}

// The radii of a round chart's rings: one ring per dataset, inside the same circle.
function ringRadius(type, index, count) {
  const inner = type === 'doughnut' ? 40 : 0;
  const outer = 75;
  const step = (outer - inner) / count;
  const from = inner + step * index;
  return [`${Math.round(from + (index > 0 || type === 'doughnut' ? 2 : 0))}%`, `${Math.round(from + step)}%`];
}

// The series of a chart, one per dataset. A dataset's own options (PHP: dataset($label,
// $data, $options)) are ECharts series options, merged last: they win.
export function buildSeries(data, type, { patterns = false, theme = null } = {}) {
  const labels = data.labels ?? [];
  const datasets = data.datasets ?? [];

  if (ROUND_TYPES.includes(type)) {
    return datasets.map(({ label, data: values, ...own }, index) => deepMerge({
      type: 'pie',
      name: label,
      radius: ringRadius(type, index, datasets.length),
      center: ['50%', '55%'],
      ...(type === 'polarArea' ? { roseType: 'area' } : {}),
      data: labels.map((name, position) => ({ name: String(name), value: values?.[position] ?? null })),
      ...(theme?.surface ? { itemStyle: { borderColor: theme.surface, borderWidth: 2 } } : {}),
      // The legend names the slices; labels around a small chart would be cut off.
      label: { show: false },
      labelLine: { show: false },
    }, own));
  }

  // A gauge per dataset (side by side): its value on a dial, named by its label. The number
  // moves to a new value (valueAnimation), unless the user asked for less motion.
  if (type === 'gauge') {
    const count = Math.max(1, datasets.length);
    return datasets.map(({ label, data: values, ...own }, index) => deepMerge({
      type: 'gauge',
      name: label,
      center: [`${Math.round(((index + 0.5) * 100) / count)}%`, '58%'],
      radius: `${Math.round(Math.min(75, 95 / count))}%`,
      progress: { show: true, width: 12 },
      axisLine: { lineStyle: { width: 12, ...(theme?.grid ? { color: [[1, theme.grid]] } : {}) } },
      axisTick: { show: false },
      splitLine: { length: 8, ...(theme?.grid ? { lineStyle: { color: theme.grid } } : {}) },
      axisLabel: { distance: 16, ...(theme?.text ? { color: theme.text } : {}) },
      pointer: { width: 4 },
      title: { offsetCenter: [0, '72%'], ...(theme?.text ? { color: theme.text } : {}) },
      detail: { valueAnimation: true, fontSize: 20, offsetCenter: [0, '40%'], ...(theme?.title ? { color: theme.title } : {}) },
      data: labels.map((name, position) => ({ name: String(name), value: values?.[position] ?? null })),
    }, own));
  }

  if (type === 'radar') {
    return [{
      type: 'radar',
      data: datasets.map(({ label, data: values, ...own }, index) => deepMerge({
        name: label,
        value: values ?? [],
        symbol: patterns ? SYMBOLS[index % SYMBOLS.length] : 'circle',
        symbolSize: 8,
        ...(patterns ? { lineStyle: { type: LINE_DASHES[index % LINE_DASHES.length] } } : {}),
        // A light tint, so the series under it stay visible.
        areaStyle: { opacity: 0.2 },
      }, own)),
    }];
  }

  return datasets.map(({ label, data: values, ...own }, index) => {
    const series = {
      type: POINT_TYPES.includes(type) ? 'scatter' : type,
      name: label,
      data: POINT_TYPES.includes(type) ? (values ?? []).map(point) : (values ?? []),
    };
    if (type === 'line') {
      series.symbolSize = 8;
      series.showSymbol = true;
    }
    if (type === 'bubble') {
      // The third value is the bubble's radius; ECharts sizes a symbol by its diameter.
      series.symbolSize = (value) => (Array.isArray(value) && Number.isFinite(value[2]) ? value[2] * 2 : 8);
    }
    if (patterns && type !== 'bar') {
      series.symbol = SYMBOLS[index % SYMBOLS.length];
      if (type === 'line') {
        series.lineStyle = { type: LINE_DASHES[index % LINE_DASHES.length] };
      }
    }
    return deepMerge(series, own);
  });
}

// reducedMotion: the user asked for less motion. theme: readChartTheme(), the page's colors,
// or null when the chart has an ECharts theme of its own (Chart::theme()), which then sets
// them. Options from PHP (Chart::options()) are merged last: they win.
export function buildChartOption(options, { reducedMotion = false, theme = null } = {}) {
  const type = options.type ?? 'line';
  const patterns = usesPatterns(options);
  const data = options.data ?? { labels: [], datasets: [] };
  const datasets = data.datasets ?? [];
  const raw = options.options ?? {};
  // A chart drawn from Chart::options()' own series (a heatmap, a sankey...): Caelrik adds
  // its colors, title, tooltip and accessibility, not its series or its axes' data.
  const custom = raw.series !== undefined;
  const round = ROUND_TYPES.includes(type);
  const legend = !custom && (round || datasets.length > 1);
  const titleHeight = options.title ? 32 : 0;
  const top = titleHeight + (legend ? 28 : 0);
  // A dataZoom slider sits under the x axis: room for it.
  const zooms = Array.isArray(raw.dataZoom) ? raw.dataZoom : (raw.dataZoom ? [raw.dataZoom] : []);
  const slider = zooms.some((zoom) => (zoom?.type ?? 'slider') === 'slider');

  const axis = (axisType, extra = {}) => ({
    type: axisType,
    ...extra,
    ...(theme ? {
      axisLine: { lineStyle: { color: theme.grid } },
      axisLabel: { color: theme.text },
      splitLine: { lineStyle: { color: theme.grid } },
    } : {}),
  });

  const option = {
    ...(theme?.colors?.length ? { color: theme.colors } : {}),
    ...(theme ? {
      backgroundColor: 'transparent',
      // The font only: a color here would reach labels drawn inside bars and slices, where
      // ECharts picks one that contrasts with the fill. Text outside them is colored below.
      ...(theme.font ? { textStyle: { fontFamily: theme.font } } : {}),
    } : {}),
    ...(reducedMotion ? { animation: false } : {}),
    title: {
      show: Boolean(options.title),
      text: options.title ?? '',
      left: 'center',
      textStyle: { fontSize: 14, fontWeight: 600, ...(theme?.title ? { color: theme.title } : {}) },
    },
    legend: {
      show: legend,
      type: 'scroll',
      top: titleHeight,
      ...(theme?.text ? { textStyle: { color: theme.text } } : {}),
    },
    // Drawn by ECharts, not as HTML: no inline styles, so it works under a strict CSP.
    tooltip: {
      trigger: !custom && AXIS_TYPES.includes(type) && !POINT_TYPES.includes(type) ? 'axis' : 'item',
      renderMode: 'richText',
    },
    // The chart is named by its title (role="img" in PHP) and described by its data table:
    // ECharts' own description is off. Decals (fill patterns) tell bars and slices apart
    // without color when patterns are on.
    aria: { enabled: true, label: { enabled: false }, decal: { show: patterns && !PATTERN_TYPES.includes(type) } },
    series: custom ? [] : buildSeries(data, type, { patterns, theme }),
  };

  // A zoom slider writes its range in the page's text color.
  if (theme?.text && slider && !Array.isArray(raw.dataZoom)) {
    option.dataZoom = { textStyle: { color: theme.text } };
  }
  // A color scale (visualMap) writes its range in the page's text color.
  if (theme?.text && raw.visualMap !== undefined && !Array.isArray(raw.visualMap)) {
    option.visualMap = { textStyle: { color: theme.text } };
  }

  if (custom) {
    // The options' own axes, in the page's colors.
    option.grid = { left: 8, right: 16, bottom: slider ? 56 : 8, top: top + 16, containLabel: true };
    if (raw.xAxis !== undefined && !Array.isArray(raw.xAxis)) {
      option.xAxis = axis(raw.xAxis.type ?? 'category');
    }
    if (raw.yAxis !== undefined && !Array.isArray(raw.yAxis)) {
      option.yAxis = axis(raw.yAxis.type ?? 'value');
    }
  } else if (AXIS_TYPES.includes(type)) {
    option.grid = { left: 8, right: 16, bottom: slider ? 56 : 8, top: top + 16, containLabel: true };
    option.xAxis = POINT_TYPES.includes(type)
      ? axis('value')
      : axis('category', { data: (data.labels ?? []).map(String), boundaryGap: type === 'bar' });
    option.yAxis = axis('value');
  } else if (type === 'radar') {
    option.radar = {
      indicator: (data.labels ?? []).map((name) => ({ name: String(name) })),
      center: ['50%', '55%'],
      ...(theme ? {
        axisName: { color: theme.text },
        axisLine: { lineStyle: { color: theme.grid } },
        splitLine: { lineStyle: { color: theme.grid } },
      } : {}),
    };
  }

  return deepMerge(option, options.options);
}

// What the chart chunk draws on its own (chart.js); anything else is in chart-extras.js.
const BASIC_SERIES = ['line', 'bar', 'pie', 'radar', 'scatter'];
const EXTRA_COMPONENTS = ['dataZoom', 'visualMap', 'toolbox', 'calendar', 'dataset', 'polar', 'angleAxis', 'radiusAxis'];
const EXTRA_SERIES_PARTS = ['markLine', 'markPoint', 'markArea', 'universalTransition'];

// Whether a chart needs chart-extras.js: Chart::options() or a dataset's options use a
// series type or a component beyond Caelrik's chart types.
export function needsExtras(options) {
  const raw = options.options ?? {};
  if (options.type === 'gauge') {
    return true;
  }
  if (EXTRA_COMPONENTS.some((key) => raw[key] !== undefined)) {
    return true;
  }
  const series = [
    ...(Array.isArray(raw.series) ? raw.series : (raw.series ? [raw.series] : [])),
    ...(options.data?.datasets ?? []),
  ];
  return series.some((item) => item && typeof item === 'object' && (
    (typeof item.type === 'string' && !BASIC_SERIES.includes(item.type))
    || EXTRA_SERIES_PARTS.some((key) => item[key] !== undefined)
  ));
}

// New data for a chart (from url(), refresh() or Caelrik.updateChart()), with each dataset's
// options from PHP (dataset()'s third argument) kept, by position.
export function withOwnOptions(data, previous) {
  const own = (previous?.datasets ?? []).map((dataset) => Object.fromEntries(
    Object.entries(dataset).filter(([key]) => key !== 'label' && key !== 'data'),
  ));
  return {
    ...data,
    datasets: (data.datasets ?? []).map((dataset, index) => ({ ...own[index], ...dataset })),
  };
}

// Text alternative for charts whose data arrives over HTTP (PHP renders it for embedded data),
// in a visually hidden div, as PHP writes it.
export function renderDataTable(figure, caption, data) {
  figure.querySelector('.caelrik-chart__data')?.remove();
  const wrapper = document.createElement('div');
  wrapper.className = 'visually-hidden caelrik-chart__data';
  const table = wrapper.appendChild(document.createElement('table'));
  table.createCaption().textContent = caption;

  const head = table.createTHead().insertRow();
  head.appendChild(document.createElement('th')).scope = 'col';
  for (const dataset of data.datasets ?? []) {
    const th = head.appendChild(document.createElement('th'));
    th.scope = 'col';
    th.textContent = dataset.label ?? '';
  }

  const body = table.createTBody();
  (data.labels ?? []).forEach((label, index) => {
    const row = body.insertRow();
    const th = row.appendChild(document.createElement('th'));
    th.scope = 'row';
    th.textContent = String(label);
    for (const dataset of data.datasets ?? []) {
      row.insertCell().textContent = dataset.data?.[index] ?? '';
    }
  });

  figure.appendChild(wrapper);
  return table;
}

// The container's shape for a chart without a fixed height: square for round charts, twice
// as wide as high for the others.
export function chartShape(type) {
  return ['pie', 'doughnut', 'polarArea', 'radar', 'gauge'].includes(type) ? 'square' : 'wide';
}
