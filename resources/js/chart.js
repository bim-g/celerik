// Charts (Components\Chart) on Apache ECharts, tree-shaken from echarts/core: the chart types
// of Chart::type() and the components they use, in the chart chunk that pages without a chart
// never load. Charts whose Chart::options() use more (a heatmap, dataZoom, a toolbox...) also
// load chart-extras.js.
import {
  BarChart, LineChart, PieChart, RadarChart, ScatterChart,
} from 'echarts/charts';
import {
  AriaComponent, GridComponent, LegendComponent, RadarComponent, TitleComponent, TooltipComponent,
} from 'echarts/components';
import { init, registerTheme, use } from 'echarts/core';
import { LabelLayout } from 'echarts/features';
import { CanvasRenderer, SVGRenderer } from 'echarts/renderers';
import themes from 'virtual:caelrik-chart-themes';
import {
  buildChartOption, chartShape, needsExtras, readChartTheme, renderDataTable,
} from './chart-config.js';
import { colorMode, pickTheme, resolveTheme } from './chart-theme.js';
import { prefersReducedMotion } from './core.js';

use([
  LineChart, BarChart, PieChart, RadarChart, ScatterChart,
  TitleComponent, TooltipComponent, LegendComponent, GridComponent, RadarComponent, AriaComponent,
  LabelLayout, SVGRenderer, CanvasRenderer,
]);

export async function initChart(element, options) {
  const container = element.querySelector('.caelrik-chart__canvas');
  const surface = element.querySelector('.caelrik-chart__surface');
  if (options.height) {
    container.style.height = `${options.height}px`;
  } else {
    container.classList.add(`caelrik-chart__canvas--${chartShape(options.type ?? 'line')}`);
  }

  if (needsExtras(options)) {
    await import('./chart-extras.js');
  }

  // An ECharts theme of its own (Chart::theme()), for the page's color mode; without one,
  // flat colors that follow Bootstrap and the color mode.
  const themeName = await resolveTheme(pickTheme(options.theme, colorMode(element)), {
    register: registerTheme,
    loaders: themes,
  });
  const pageTheme = themeName === null ? readChartTheme(element) : null;
  const reducedMotion = prefersReducedMotion();

  const chart = init(surface, themeName ?? undefined, { renderer: options.renderer ?? 'svg' });
  chart.setOption(buildChartOption(options, { reducedMotion, theme: pageTheme }));

  // The chart follows its container: a tile made wider, a sidebar closed.
  if (typeof ResizeObserver === 'function') {
    new ResizeObserver(() => chart.resize()).observe(container);
  }

  if (options.url) {
    fetch(options.url, { headers: { Accept: 'application/json' } })
      .then((response) => {
        if (!response.ok) {
          throw new Error(`HTTP ${response.status}`);
        }
        return response.json();
      })
      .then(async (payload) => {
        const loaded = { ...options, data: payload.data };
        if (needsExtras(loaded)) {
          await import('./chart-extras.js');
        }
        chart.setOption(buildChartOption(loaded, { reducedMotion, theme: pageTheme }), { replaceMerge: ['series'] });
        renderDataTable(element, surface.getAttribute('aria-label') ?? '', payload.data);
      })
      .catch((error) => console.error(`Caelrik: failed to load chart #${element.id}`, error));
  }

  return chart;
}
