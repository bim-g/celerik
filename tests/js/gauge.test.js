import {
  bandOf, bandStops, barHeight, buildGaugeOption, buildSparklineOption, describeSparkline, formatNumber, gaugeText,
  gaugeValueText, meterNumber,
} from '../../resources/js/gauge-config.js';

const colors = {
  primary: '#0d6efd', secondary: '#6c757d', success: '#198754', danger: '#dc3545', warning: '#997404', info: '#055160',
  track: '#e9ecef', target: '#000', text: '#6c757d', title: '#212529', font: 'system-ui',
};

const cpu = {
  value: 72, min: 0, max: 100, target: 90, format: '{value}%', shape: 'arc', size: 'md', color: 'primary', scale: true,
  bands: [
    { from: 0, to: 60, color: 'success', label: 'Normal' },
    { from: 60, to: 85, color: 'warning', label: 'High' },
    { from: 85, to: 100, color: 'danger', label: 'Critical' },
  ],
  labels: { target: 'target {target}' },
};

describe('gauge texts', () => {
  test('numbers are written as PHP writes them', () => {
    expect(formatNumber(1250)).toBe('1,250');
    expect(formatNumber(2.456)).toBe('2.46');
    expect(formatNumber(2500, 1)).toBe('2,500.0');
    expect(gaugeText({ format: '${value}' }, 84000)).toBe('$84,000');
  });

  test('the meter says the value, its band and the target; above the maximum it stays in range', () => {
    expect(bandOf(cpu, 72).label).toBe('High');
    expect(gaugeValueText(cpu, 72)).toBe('72%, High, target 90%');
    expect(gaugeValueText(cpu, 95)).toBe('95%, Critical, target 90%');
    expect(gaugeValueText({ ...cpu, labels: { target: 'objectif {target}' } }, 10)).toBe('10%, Normal, objectif 90%');
    expect(meterNumber(cpu, 120)).toBe('100');
    expect(gaugeValueText({ format: '{value}' }, 120)).toBe('120');
  });
});

describe('gauge options', () => {
  test('a dial: bands on an outer ring, the value in its band color with a needle, and the target', () => {
    const { series } = buildGaugeOption(cpu, 72, { colors });
    expect(series.map((one) => one.id)).toEqual(['bands', 'value', 'target']);
    const [bands, value, target] = series;
    expect(bands.axisLine.lineStyle.color).toEqual([[0.6, colors.success], [0.85, colors.warning], [1, colors.danger]]);
    expect(value).toMatchObject({
      type: 'gauge', min: 0, max: 100, startAngle: 180, endAngle: 0,
      progress: { show: true, itemStyle: { color: colors.warning } },
      data: [{ value: 72 }],
    });
    expect(value.detail.formatter(72)).toBe('{value|72%}\n{band|High}');
    expect(value.axisLabel.formatter(100)).toBe('100%');
    expect(target.data).toEqual([{ value: 90 }]);
  });

  test('above the maximum the needle stops at the end, and the number says the real value', () => {
    const [value] = buildGaugeOption({ format: '{value} ms', max: 500 }, 720, { colors }).series;
    expect(value.data).toEqual([{ value: 500 }]);
    expect(value.detail.formatter(500)).toBe('{value|720 ms}');
  });

  test('the bands leave the track between them; a small dial has no scale; less motion, no animation', () => {
    expect(bandStops({ min: 0, max: 200, bands: [{ from: 50, to: 100, color: 'danger' }] }, colors))
      .toEqual([[0.25, colors.track], [0.5, colors.danger], [1, colors.track]]);
    const option = buildGaugeOption({ size: 'sm' }, 10, { colors, reducedMotion: true });
    expect(option.animation).toBe(false);
    expect(option.series[0].axisLabel.show).toBe(false);
    expect(option.series[0].detail.valueAnimation).toBe(false);
  });

  test('a bar: the value on its track, the target as a line, the bands as a stripe above', () => {
    const quota = {
      ...cpu, shape: 'linear', max: 2000, target: 1500, bands: [{ from: 0, to: 1500, color: 'success', label: 'OK' }],
    };
    const option = buildGaugeOption(quota, 2500, { colors });
    const [value, bands] = option.series;
    expect(value).toMatchObject({ type: 'bar', data: [2000], showBackground: true, itemStyle: { color: colors.primary } });
    expect(value.markLine.data).toEqual([{ xAxis: 1500 }]);
    expect(bands.markArea.data).toEqual([[{ xAxis: 0, itemStyle: { color: colors.success } }, { xAxis: 1500 }]]);
    expect(option.grid).toHaveLength(2);
    expect(option.xAxis[0]).toMatchObject({ min: 0, max: 2000, show: false });
    expect(barHeight(quota)).toBe(17);
    expect(barHeight({ size: 'lg' })).toBe(18);
  });
});

describe('sparkline options', () => {
  test('a line without axes, a dot on its last value, and each value on hover (escaped)', () => {
    const option = buildSparklineOption({ type: 'area', markLast: true, label: 'Revenue <EUR>' }, [8, 9, 1200], { color: '#0d6efd' });
    const [line] = option.series;
    expect(line).toMatchObject({ type: 'line', data: [8, 9, 1200], areaStyle: { opacity: 0.15 } });
    expect(line.symbol(9, { dataIndex: 1 })).toBe('none');
    expect(line.symbol(1200, { dataIndex: 2 })).toBe('circle');
    expect(option.xAxis.show).toBe(false);
    expect(option.yAxis.show).toBe(false);
    expect(option.tooltip.formatter([{ value: 1200 }])).toBe('Revenue &#60;EUR&#62;: 1,200');
  });

  test('bars from zero, the negative ones outlined', () => {
    const [bars] = buildSparklineOption({ type: 'bar' }, [3, -2], { color: '#198754' }).series;
    expect(bars.data[0]).toBe(3);
    expect(bars.data[1]).toMatchObject({ value: -2, itemStyle: { color: 'transparent', borderColor: '#198754' } });
  });

  test('its name follows its values', () => {
    expect(describeSparkline('{label}, last {count} values: from {first} to {last}, lowest {min}, highest {max}.', 'Visits', [1200, 900.5, 1500]))
      .toBe('Visits, last 3 values: from 1,200 to 1,500, lowest 900.5, highest 1,500.');
  });
});
