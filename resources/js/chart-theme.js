// Chart themes (Chart::theme()). A chart's theme is one of:
// - the name of a theme ECharts ships (vintage, macarons, dark...), loaded only when a
//   chart uses it;
// - the name of a theme the page registered with Caelrik.registerChartTheme(name, theme);
// - a theme object from PHP, e.g. a JSON file made with the ECharts Theme Builder.
// This module has no ECharts in it: the entry script registers themes before any chart loads.

export const registeredThemes = new Map();

// The Theme Builder's JSON export wraps the theme: {"version": 1, "themeName": "...",
// "theme": {...}}. Its JS export, or a hand-written theme, is the theme itself.
export function unwrapTheme(theme) {
  if (theme && typeof theme === 'object' && theme.theme && typeof theme.theme === 'object'
    && ('themeName' in theme || 'version' in theme)) {
    return theme.theme;
  }
  return theme;
}

// Caelrik.registerChartTheme('brand', {color: [...]}): charts with theme('brand') use it.
export function registerChartTheme(name, theme) {
  if (typeof name !== 'string' || name === '' || !theme || typeof theme !== 'object') {
    throw new TypeError('registerChartTheme() takes a name and a theme object.');
  }
  registeredThemes.set(name, unwrapTheme(theme));
}

// The page's color mode, from Bootstrap's data-bs-theme on the chart or an ancestor.
export function colorMode(element) {
  return element.closest('[data-bs-theme]')?.getAttribute('data-bs-theme') === 'dark' ? 'dark' : 'light';
}

// The theme for a color mode, from PHP's {light, dark}: the dark one when there is one.
export function pickTheme(spec, mode) {
  if (!spec) {
    return null;
  }
  return mode === 'dark' && spec.dark !== undefined && spec.dark !== null ? spec.dark : (spec.light ?? null);
}

let inline = 0;

// Registers the theme a chart needs with ECharts (register: echarts.registerTheme) and
// returns the name to start the chart with, or null for Caelrik's own colors. loaders: the
// themes ECharts ships, name => () => import(...).
export async function resolveTheme(theme, { register, loaders = {} }) {
  if (theme === null || theme === undefined) {
    return null;
  }
  if (typeof theme === 'object') {
    inline += 1;
    const name = `caelrik-chart-theme-${inline}`;
    register(name, unwrapTheme(theme));
    return name;
  }
  if (registeredThemes.has(theme)) {
    register(theme, registeredThemes.get(theme));
    return theme;
  }
  if (Object.hasOwn(loaders, theme)) {
    register(theme, (await loaders[theme]()).default);
    return theme;
  }
  console.warn(`Caelrik: unknown chart theme "${theme}". Register it with Caelrik.registerChartTheme().`);
  return null;
}
