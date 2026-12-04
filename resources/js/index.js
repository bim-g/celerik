import 'datatables.net-bs5/css/dataTables.bootstrap5.css';
import 'datatables.net-buttons-bs5/css/buttons.bootstrap5.css';
import '../scss/caelrik.scss';

import { registerChartTheme } from './chart-theme.js';
import { autoInit, init, register } from './core.js';

// Each library is loaded on demand, only on pages that contain that component.
register('grid', async (element, options) => (await import('./grid.js')).initGrid(element, options));
register('listview', async (element, options) => (await import('./listview.js')).initListView(element, options));
register('treeview', async (element, options) => (await import('./tree.js')).initTree(element, options));
register('treelist', async (element, options) => (await import('./treelist.js')).initTreeList(element, options));
register('taskboard', async (element, options) => (await import('./taskboard.js')).initTaskBoard(element, options));
register('usermenu', async (element, options) => (await import('./usermenu.js')).initUserMenu(element, options));
// The layout, the breadcrumb, cards, record views, stats, timelines, QR codes and barcodes are HTML and CSS (Bootstrap's offcanvas opens the sidebar on
// small screens): nothing to set up.
register('adminlayout', () => true);
register('breadcrumb', () => true);
register('card', () => true);
register('recordview', () => true);
register('stat', () => true);
register('stats', () => true);
register('timeline', () => true);
register('qrcode', () => true);
register('barcode', () => true);
register('orgchart', async (element, options) => (await import('./orgchart.js')).initOrgChart(element, options));
register('map', async (element, options) => (await import('./map.js')).initMap(element, options));
register('pdfviewer', async (element, options) => (await import('./pdfviewer.js')).initPdfViewer(element, options));
register('mediaplayer', async (element, options) => (await import('./mediaplayer.js')).initMediaPlayer(element, options));
register('gantt', async (element, options) => (await import('./gantt.js')).initGantt(element, options));
register('carousel', async (element, options) => (await import('./carousel.js')).initCarousel(element, options));
register('chip', async (element, options) => (await import('./display.js')).initChip(element, options));
register('tooltip', async (element, options) => (await import('./display.js')).initTooltip(element, options));
// A popover is a disclosure, as the user menu is: Escape, focus and clicks elsewhere close it.
register('popover', async (element) => (await import('./usermenu.js')).initUserMenu(element));
register('accordion', async (element, options) => (await import('./layout.js')).initAccordion(element, options));
register('splitter', async (element, options) => (await import('./layout.js')).initSplitter(element, options));
register('tilelayout', async (element, options) => (await import('./tilelayout.js')).initTileLayout(element, options));
register('navigation', async (element, options) => (await import('./menu.js')).initNavigation(element, options));
register('menubutton', async (element) => (await import('./menu.js')).initMenuButton(element));
register('splitbutton', async (element) => (await import('./menu.js')).initMenuButton(element));
register('toolbar', async (element) => (await import('./menu.js')).initToolbar(element));
register('contextmenu', async (element, options) => (await import('./menu.js')).initContextMenu(element, options));
register('chart', async (element, options) => (await import('./chart.js')).initChart(element, options));
register('diagram', async (element, options) => (await import('./diagram.js')).initDiagram(element, options));
register('gauge', async (element, options) => (await import('./gauge.js')).initGauge(element, options));
register('sparkline', async (element, options) => (await import('./sparkline.js')).initSparkline(element, options));
register('form', async (element, options) => (await import('./form.js')).initForm(element, options));
register('scheduler', async (element, options) => (await import('./scheduler.js')).initScheduler(element, options));
register('modal', async (element, options) => (await import('./modal.js')).initModal(element, options));
register('tabs', async (element, options) => (await import('./tabs.js')).initTabs(element, options));
register('notification', async (element, options) => (await import('./notification.js')).initNotification(element, options));
register('filemanager', async (element, options) => (await import('./filemanager.js')).initFileManager(element, options));
register('themebuilder', async (element, options) => (await import('./themebuilder.js')).initThemeBuilder(element, options));

// Shows a toast from JavaScript, e.g. after an AJAX request: Caelrik.notify('success', 'Saved.').
// The message is always treated as text.
async function notify(type, message) {
  return (await import('./notification.js')).notify(type, message);
}

// What needs JavaScript is shown once it runs (e.g. actions that open a form).
document.documentElement.classList.add('caelrik-js');

// Request actions (Action::request()) anywhere on the page, including rows a grid draws
// later: one listener asks for confirmation and sends the request, or opens the action's
// form (Action::form()).
document.addEventListener('submit', (event) => {
  const form = event.target;
  if (form instanceof HTMLFormElement && form.matches('form.caelrik-action')) {
    event.preventDefault();
    const { submitter } = event;
    if (form.dataset.caelrikFormModal) {
      import('./action-form.js').then(({ openActionForm }) => openActionForm(form));
      return;
    }
    import('./action.js').then(({ submitAction }) => submitAction(form, { submitter }));
  }
});

// Gives a chart new data, e.g. from a WebSocket: Caelrik.updateChart('sales', {labels: [...],
// datasets: [{label: 'Sales', data: [...]}]}); its data table follows. A gauge takes a value
// (Caelrik.updateChart('cpu', 81)), a sparkline its values (Caelrik.updateChart('visits', [3, 5, 4])).
function updateChart(target, data) {
  const element = typeof target === 'string' ? document.getElementById(target) : target;
  element?.dispatchEvent(new CustomEvent('caelrik:data', { detail: data }));
}

// Gives a diagram its state: Caelrik.updateDiagram('signup', {current: 'valid', done: ['form']}).
function updateDiagram(target, state) {
  updateChart(target, state);
}

// Registers an ECharts theme for Chart::theme('name'), before or after charts load:
// Caelrik.registerChartTheme('brand', {color: ['#0b5', '#e60']}).
const Caelrik = {
  register, init, notify, registerChartTheme, updateChart, updateDiagram,
};
window.Caelrik = Caelrik;

autoInit();

export default Caelrik;
