import {
  buildChartOption, buildSeries, chartShape, LINE_DASHES, needsExtras, renderDataTable, SYMBOLS, withOwnOptions,
} from '../../resources/js/chart-config.js';
import {
  colorMode, pickTheme, registerChartTheme, registeredThemes, resolveTheme, unwrapTheme,
} from '../../resources/js/chart-theme.js';
import { readOptions } from '../../resources/js/core.js';
import { loadFixture } from './helpers.js';

const theme = {
  colors: ['#0d6efd', '#d63384', '#198754'], text: '#6c757d', title: '#212529', grid: '#dee2e6', surface: '#ffffff', font: 'system-ui',
};

describe('chart option', () => {
  test('builds an ECharts option from the PHP options', () => {
    const figure = loadFixture('chart');
    const option = buildChartOption(readOptions(figure));

    expect(option.xAxis).toMatchObject({ type: 'category', data: ['Jan', 'Feb', 'Mar'], boundaryGap: true });
    expect(option.yAxis.type).toBe('value');
    expect(option.series).toEqual([{ type: 'bar', name: 'Revenue', data: [1200, 1900, 1500] }]);
    expect(option.title).toMatchObject({ show: true, text: 'Monthly revenue' });
    // One series: no legend. The tooltip follows the axis, drawn without HTML (CSP).
    expect(option.legend.show).toBe(false);
    expect(option.tooltip).toEqual({ trigger: 'axis', renderMode: 'richText' });
    // The chart is named by its title, not by ECharts' generated description.
    expect(option.aria.label.enabled).toBe(false);
    expect(chartShape('bar')).toBe('wide');
    expect(chartShape('doughnut')).toBe('square');
  });

  test('raw options are merged last; arrays replace', () => {
    const option = buildChartOption({
      data: { labels: ['a'], datasets: [{ label: 'A', data: [1] }] },
      options: { legend: { bottom: 0 }, yAxis: { name: 'Count' }, dataZoom: [{ type: 'inside' }] },
    });

    expect(option.legend).toMatchObject({ bottom: 0, type: 'scroll' });
    expect(option.yAxis).toEqual({ type: 'value', name: 'Count' });
    expect(option.dataZoom).toEqual([{ type: 'inside' }]);
  });

  test('reduced motion turns animation off, unless PHP options set it', () => {
    expect(buildChartOption({}).animation).toBeUndefined();
    expect(buildChartOption({}, { reducedMotion: true }).animation).toBe(false);
    expect(buildChartOption({ options: { animation: true } }, { reducedMotion: true }).animation).toBe(true);
  });

  test('the page theme colors series, text and grid; without it, ECharts\' theme does', () => {
    const data = { labels: ['Jan'], datasets: [{ label: 'A', data: [1] }] };
    const option = buildChartOption({ data }, { theme });

    expect(option.color).toEqual(theme.colors);
    // The font only: labels inside shapes keep ECharts' contrasting color.
    expect(option.textStyle).toEqual({ fontFamily: 'system-ui' });
    expect(option.legend.textStyle.color).toBe('#6c757d');
    expect(option.xAxis.axisLabel.color).toBe('#6c757d');
    expect(option.title.textStyle.color).toBe('#212529');
    expect(option.yAxis.splitLine.lineStyle.color).toBe('#dee2e6');
    expect(option.backgroundColor).toBe('transparent');

    const themed = buildChartOption({ data });
    expect(themed).not.toHaveProperty('color');
    expect(themed).not.toHaveProperty('textStyle');
    expect(themed.yAxis).not.toHaveProperty('splitLine');
  });

  test('line charts tell series apart without color; dataset options from PHP win', () => {
    const data = {
      labels: ['Jan'],
      datasets: [{ label: 'North', data: [1] }, { label: 'South', data: [2], symbol: 'emptyCircle', smooth: true }],
    };
    const option = buildChartOption({ type: 'line', data });

    expect(option.series[0]).toMatchObject({ symbol: SYMBOLS[0], lineStyle: { type: LINE_DASHES[0] }, name: 'North' });
    expect(option.series[1]).toMatchObject({ symbol: 'emptyCircle', lineStyle: { type: LINE_DASHES[1] }, smooth: true });
    expect(option.legend.show).toBe(true);
    expect(new Set(SYMBOLS).size).toBe(SYMBOLS.length);
    expect(data.datasets[0]).not.toHaveProperty('symbol'); // the PHP options are not changed
  });

  test('patterns: on for line, radar and scatter; decals when asked on bars and slices', () => {
    const data = { labels: ['Jan'], datasets: [{ label: 'A', data: [1] }] };
    expect(buildChartOption({ type: 'radar', data }).series[0].data[0].symbol).toBe('circle');
    expect(buildChartOption({ type: 'scatter', data }).series[0]).not.toHaveProperty('lineStyle');
    expect(buildChartOption({ type: 'bar', data }).aria.decal.show).toBe(false);
    expect(buildChartOption({ type: 'bar', data, patterns: true }).aria.decal.show).toBe(true);
    expect(buildChartOption({ type: 'line', data, patterns: false }).series[0]).not.toHaveProperty('symbol');
  });

  test('pie, doughnut and polar area: one ring per dataset, a slice per label', () => {
    const data = { labels: ['A', 'B'], datasets: [{ label: '2025', data: [1, 2] }, { label: '2026', data: [3, 4] }] };

    const [pie] = buildSeries({ ...data, datasets: [data.datasets[0]] }, 'pie', { theme });
    expect(pie).toMatchObject({
      type: 'pie', name: '2025', radius: ['0%', '75%'], data: [{ name: 'A', value: 1 }, { name: 'B', value: 2 }],
    });
    expect(pie.itemStyle).toEqual({ borderColor: '#ffffff', borderWidth: 2 });

    const rings = buildSeries(data, 'doughnut');
    expect(rings.map((ring) => ring.radius)).toEqual([['42%', '58%'], ['60%', '75%']]);
    expect(buildSeries(data, 'polarArea')[0].roseType).toBe('area');
    expect(buildChartOption({ type: 'pie', data }).tooltip.trigger).toBe('item');
    expect(buildChartOption({ type: 'pie', data })).not.toHaveProperty('xAxis');
  });

  test('radar: an indicator per label, a value list per dataset', () => {
    const option = buildChartOption({
      type: 'radar', data: { labels: ['Speed', 'Range'], datasets: [{ label: 'A', data: [3, 4] }] },
    });

    expect(option.radar.indicator).toEqual([{ name: 'Speed' }, { name: 'Range' }]);
    expect(option.series[0].data[0]).toMatchObject({ name: 'A', value: [3, 4] });
  });

  test('scatter and bubble: points on two value axes; a bubble is sized by its radius', () => {
    const data = { datasets: [{ label: 'A', data: [{ x: 1, y: 2, r: 5 }, [3, 4]] }] };
    const option = buildChartOption({ type: 'bubble', data });

    expect(option.xAxis.type).toBe('value');
    expect(option.series[0]).toMatchObject({ type: 'scatter', data: [[1, 2, 5], [3, 4]] });
    expect(option.series[0].symbolSize([1, 2, 5])).toBe(10);
    expect(option.series[0].symbolSize([3, 4])).toBe(8);
    expect(option.tooltip.trigger).toBe('item');
  });

  test('a chart drawn from its options\' own series keeps their axes; Caelrik adds only colors and text', () => {
    const option = buildChartOption({
      title: 'Busy hours',
      options: {
        xAxis: { type: 'category', data: ['Mon', 'Tue'] },
        yAxis: { type: 'category', data: ['9h', '12h'] },
        series: [{ type: 'heatmap', data: [[0, 0, 5]] }],
      },
    }, { theme });

    expect(option.series).toEqual([{ type: 'heatmap', data: [[0, 0, 5]] }]);
    expect(option.xAxis).toMatchObject({ type: 'category', data: ['Mon', 'Tue'], axisLabel: { color: '#6c757d' } });
    expect(option.xAxis).not.toHaveProperty('boundaryGap');
    expect(option.yAxis).toMatchObject({ type: 'category', data: ['9h', '12h'] });
    expect(option.legend.show).toBe(false);
    expect(option.tooltip.trigger).toBe('item');
  });

  test('a dataZoom slider gets room under the x axis', () => {
    const data = { labels: ['a'], datasets: [{ label: 'A', data: [1] }] };
    expect(buildChartOption({ data }).grid.bottom).toBe(8);
    expect(buildChartOption({ data, options: { dataZoom: [{ type: 'inside' }] } }).grid.bottom).toBe(8);
    expect(buildChartOption({ data, options: { dataZoom: [{ type: 'inside' }, { type: 'slider' }] } }).grid.bottom).toBe(56);
    expect(buildChartOption({ data, options: { dataZoom: {} } }).grid.bottom).toBe(56);
  });

  test('only charts that use more than Caelrik\'s chart types load the extras', () => {
    const data = { labels: ['a'], datasets: [{ label: 'A', data: [1] }] };
    expect(needsExtras({ type: 'line', data })).toBe(false);
    expect(needsExtras({ type: 'bar', data, options: { legend: { bottom: 0 }, series: [{ type: 'line' }] } })).toBe(false);

    expect(needsExtras({ data, options: { dataZoom: [{ type: 'inside' }] } })).toBe(true);
    expect(needsExtras({ data, options: { toolbox: { feature: { saveAsImage: {} } } } })).toBe(true);
    expect(needsExtras({ options: { series: [{ type: 'heatmap', data: [] }] } })).toBe(true);
    expect(needsExtras({ options: { series: { type: 'funnel' } } })).toBe(true);
    expect(needsExtras({ data: { datasets: [{ label: 'A', data: [1], markLine: { data: [{ type: 'average' }] } }] } })).toBe(true);
    expect(needsExtras({ data: { datasets: [{ label: 'A', data: [1], type: 'line' }] } })).toBe(false);
  });

  test('renders an accessible data table for remote data', () => {
    document.body.innerHTML = '<figure id="f"></figure>';
    const table = renderDataTable(document.getElementById('f'), 'Signups', {
      labels: ['Mon', 'Tue'],
      datasets: [{ label: 'Users', data: [3, 5] }],
    });

    expect(table.caption.textContent).toBe('Signups');
    expect(table.querySelector('tbody tr:nth-child(2)').textContent).toBe('Tue5');
    // In a visually hidden div: a table cannot be shrunk to 1px.
    expect(table.parentElement.classList.contains('visually-hidden')).toBe(true);
    expect(table.classList.contains('visually-hidden')).toBe(false);
  });
});

describe('chart themes', () => {
  afterEach(() => registeredThemes.clear());

  test('the theme follows the color mode; the light one is the default', () => {
    document.body.innerHTML = '<div data-bs-theme="dark"><figure id="f"></figure></div><figure id="g"></figure>';
    expect(colorMode(document.getElementById('f'))).toBe('dark');
    expect(colorMode(document.getElementById('g'))).toBe('light');

    expect(pickTheme({ light: 'vintage', dark: 'dark' }, 'dark')).toBe('dark');
    expect(pickTheme({ light: 'vintage' }, 'dark')).toBe('vintage');
    expect(pickTheme({ light: 'vintage', dark: 'dark' }, 'light')).toBe('vintage');
    expect(pickTheme(undefined, 'light')).toBeNull();
  });

  test('a theme ECharts ships is loaded when a chart uses it', async () => {
    const register = jest.fn();
    const loaders = { vintage: jest.fn(async () => ({ default: { color: ['#d87c7c'] } })), shine: jest.fn() };

    expect(await resolveTheme('vintage', { register, loaders })).toBe('vintage');
    expect(register).toHaveBeenCalledWith('vintage', { color: ['#d87c7c'] });
    expect(loaders.shine).not.toHaveBeenCalled();
    expect(await resolveTheme(null, { register, loaders })).toBeNull();
  });

  test('a theme the page registers, and a Theme Builder export, unwrapped', async () => {
    const register = jest.fn();
    registerChartTheme('brand', { version: 1, themeName: 'brand', theme: { color: ['#0b5'] } });

    expect(await resolveTheme('brand', { register })).toBe('brand');
    expect(register).toHaveBeenCalledWith('brand', { color: ['#0b5'] });
    expect(() => registerChartTheme('', {})).toThrow(TypeError);
    expect(unwrapTheme({ color: ['#000'], theme: 'not a wrapper' })).toEqual({ color: ['#000'], theme: 'not a wrapper' });
  });

  test('a theme array from PHP gets a name of its own', async () => {
    const register = jest.fn();
    const first = await resolveTheme({ color: ['#123456'] }, { register });
    const second = await resolveTheme({ color: ['#654321'] }, { register });

    expect(first).not.toBe(second);
    expect(register).toHaveBeenCalledWith(first, { color: ['#123456'] });
  });

  test('an unknown name falls back to the page colors, with a warning', async () => {
    const warn = jest.spyOn(console, 'warn').mockImplementation(() => {});
    expect(await resolveTheme('nope', { register: jest.fn(), loaders: {} })).toBeNull();
    expect(warn).toHaveBeenCalledWith(expect.stringContaining('"nope"'));
    warn.mockRestore();
  });
});

describe('chart gauge', () => {
  const data = (values, options = {}) => ({
    labels: ['CPU'],
    datasets: [{ label: 'Load', data: values, ...options }],
  });

  test('a gauge per dataset: its value on a dial, named by its label, in the page colors', () => {
    const [series] = buildSeries(data([72], { max: 200, detail: { formatter: '{value}%' } }), 'gauge', { theme });
    expect(series).toMatchObject({
      type: 'gauge',
      name: 'Load',
      center: ['50%', '58%'],
      radius: '75%',
      max: 200,
      data: [{ name: 'CPU', value: 72 }],
      axisLine: { lineStyle: { color: [[1, '#dee2e6']] } },
      axisLabel: { color: '#6c757d' },
      title: { color: '#6c757d' },
      // The dataset's own options win, the rest stays.
      detail: { formatter: '{value}%', valueAnimation: true, color: '#212529' },
      progress: { show: true },
    });
  });

  test('several gauges stand side by side', () => {
    const series = buildSeries({
      labels: ['Now'],
      datasets: [{ label: 'CPU', data: [72] }, { label: 'Memory', data: [41] }, { label: 'Disk', data: [93] }],
    }, 'gauge');
    expect(series.map((item) => item.center[0])).toEqual(['17%', '50%', '83%']);
    expect(series[0].radius).toBe('32%');
  });

  test('a gauge chart has no axes nor legend, is square, and loads the extras chunk', () => {
    const option = buildChartOption({ type: 'gauge', data: data([72]) });
    expect(option.xAxis).toBeUndefined();
    expect(option.legend.show).toBe(false);
    expect(option.tooltip.trigger).toBe('item');
    expect(chartShape('gauge')).toBe('square');
    expect(needsExtras({ type: 'gauge', data: data([72]) })).toBe(true);
  });

  test("new data keeps each dataset's options from PHP, by position", () => {
    const previous = data([72], { min: 0, max: 200, detail: { formatter: '{value} ms' } });
    expect(withOwnOptions(data([81]), previous)).toEqual(data([81], { min: 0, max: 200, detail: { formatter: '{value} ms' } }));
    // The new data's own options win; a dataset the PHP chart did not have keeps none.
    expect(withOwnOptions({ labels: ['A'], datasets: [{ label: 'X', data: [1], max: 10 }, { label: 'Y', data: [2] }] }, previous))
      .toEqual({ labels: ['A'], datasets: [{ label: 'X', data: [1], min: 0, max: 10, detail: { formatter: '{value} ms' } }, { label: 'Y', data: [2] }] });
  });
});
