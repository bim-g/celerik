// A Vite plugin that serves the themes ECharts ships (node_modules/echarts/theme/*.js) to
// resources/js/chart.js, each as a small lazy chunk.
//
// Those files are UMD scripts that call echarts.registerTheme(name, theme): bundled as they
// are, they would require a second copy of ECharts. They are run here, at build time, with a
// stand-in `echarts` that keeps the theme, and each becomes a module exporting it:
//
//   import themes from 'virtual:caelrik-chart-themes';
//   const theme = (await themes.vintage()).default;   // {color: [...], backgroundColor: ...}
import { readdirSync, readFileSync } from 'node:fs';
import { createRequire } from 'node:module';
import { basename, dirname, join } from 'node:path';
import vm from 'node:vm';

const LIST = 'virtual:caelrik-chart-themes';
const THEME = 'virtual:caelrik-chart-theme/';

// The theme a file registers: run as a browser script, with `echarts` as a global.
export function readTheme(file) {
  let registered = null;
  const context = vm.createContext({
    console: globalThis.console,
    echarts: { registerTheme: (name, theme) => { registered = theme; } },
  });
  vm.runInContext(readFileSync(file, 'utf8'), context, { filename: file });
  if (!registered) {
    throw new Error(`${file} registers no ECharts theme.`);
  }
  // Out of the sandbox, as plain JSON.
  return JSON.parse(JSON.stringify(registered));
}

export function themeDirectory() {
  const require = createRequire(import.meta.url);
  return join(dirname(require.resolve('echarts/package.json')), 'theme');
}

export function themeNames(directory = themeDirectory()) {
  return readdirSync(directory)
    .filter((file) => file.endsWith('.js'))
    .map((file) => basename(file, '.js'))
    .sort();
}

// The notices of Apache ECharts (Apache-2.0, with its NOTICE file) and ZRender (BSD-3-Clause),
// kept at the top of every chunk that bundles them: minifying drops their own headers.
export function noticeBanner(directory = themeDirectory()) {
  const notice = readFileSync(join(directory, '..', 'NOTICE'), 'utf8').trim().split('\n').map((line) => line.trim()).filter(Boolean);
  return [
    '/*!',
    ` * ${notice.join('\n * ')}`,
    ' * Licensed under the Apache License, Version 2.0: https://www.apache.org/licenses/LICENSE-2.0',
    ' *',
    ' * ZRender: Copyright (c) 2017, Baidu Inc. All rights reserved. BSD-3-Clause license:',
    ' * https://github.com/ecomfe/zrender/blob/master/LICENSE',
    ' *',
    ' * Bundled by Caelrik UI: see THIRD_PARTY_NOTICES.md.',
    ' */',
  ].join('\n');
}

export default function echartsThemes() {
  const directory = themeDirectory();
  const banner = noticeBanner(directory);
  return {
    name: 'caelrik-echarts-themes',
    renderChunk(code, chunk) {
      const bundlesECharts = Object.keys(chunk.modules)
        .some((id) => /[\\/]node_modules[\\/](echarts|zrender)[\\/]/.test(id));
      return bundlesECharts ? { code: `${banner}\n${code}`, map: null } : null;
    },
    resolveId(id) {
      return id === LIST || id.startsWith(THEME) ? `\0${id}` : null;
    },
    load(id) {
      if (id === `\0${LIST}`) {
        const entries = themeNames(directory).map((name) => `  ${JSON.stringify(name)}: () => import(${JSON.stringify(THEME + name)}),`);
        return `export default {\n${entries.join('\n')}\n};\n`;
      }
      if (id.startsWith(`\0${THEME}`)) {
        const name = id.slice(THEME.length + 1);
        if (!themeNames(directory).includes(name)) {
          throw new Error(`ECharts has no theme "${name}".`);
        }
        // Apache ECharts, Apache-2.0: see THIRD_PARTY_NOTICES.md.
        return `/*! Apache ECharts theme "${name}", Apache-2.0 */\nexport default ${JSON.stringify(readTheme(join(directory, `${name}.js`)))};\n`;
      }
      return null;
    },
  };
}
