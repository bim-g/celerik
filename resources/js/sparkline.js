// Sparklines (Components\Sparkline) drawn by ECharts: the size of a word, a value on hover.
// Caelrik.updateChart(id, [values]) gives one new values, and its name follows.
import { BarChart, LineChart } from 'echarts/charts';
import { GridComponent, TooltipComponent } from 'echarts/components';
import { init, use } from 'echarts/core';
import { SVGRenderer } from 'echarts/renderers';
import { prefersReducedMotion } from './core.js';
import { buildSparklineOption, describeSparkline } from './gauge-config.js';

use([LineChart, BarChart, GridComponent, TooltipComponent, SVGRenderer]);

export function initSparkline(element, options) {
  const reducedMotion = prefersReducedMotion();
  // Drawn in a box of its own: the sparkline is the image, ECharts' SVG is not another.
  const host = element.querySelector('.caelrik-sparkline-chart') ?? element;
  const chart = init(host, null, { renderer: 'svg' });
  let values = (options.values ?? []).map(Number);
  const draw = () => chart.setOption(buildSparklineOption(options, values, {
    color: getComputedStyle(element).getPropertyValue('--caelrik-sparkline-color').trim(),
    reducedMotion,
  }));
  draw();

  element.addEventListener('caelrik:data', (event) => {
    const next = Array.isArray(event.detail) ? event.detail : event.detail?.values;
    if (!Array.isArray(next) || next.length < 2 || !next.every((value) => Number.isFinite(Number(value)))) {
      return;
    }
    values = next.map(Number);
    draw();
    if (options.name && options.label) {
      element.setAttribute('aria-label', describeSparkline(options.name, options.label, values));
    }
  });

  if (typeof ResizeObserver === 'function') {
    new ResizeObserver(() => chart.resize()).observe(host);
  }
  const root = element.closest('[data-bs-theme]') ?? document.documentElement;
  new MutationObserver(draw).observe(root, { attributes: true, attributeFilter: ['data-bs-theme'] });

  return chart;
}
