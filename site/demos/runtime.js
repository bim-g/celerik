// Runs in the <head> of every demo page (site/demos/build.php), right after caelrik.css and
// before the page renders: ?mode=dark sets Bootstrap's dark mode.
(function () {
  var params = new URLSearchParams(window.location.search);
  var mode = params.get('mode') === 'dark' ? 'dark' : 'light';
  document.documentElement.setAttribute('data-bs-theme', mode);

  // The example app (site/public/example/): its links to other pages, and the demo in a frame
  // (the Admin layout), keep the mode; its light and dark switch shows the current one.
  document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('a[href$=".html"]').forEach(function (link) {
      if (!/^[a-z]+:/i.test(link.getAttribute('href'))) {
        link.setAttribute('href', link.getAttribute('href') + '?mode=' + mode);
      }
    });
    document.querySelectorAll('iframe[src$=".html"]').forEach(function (frame) {
      frame.setAttribute('src', frame.getAttribute('src') + '?mode=' + mode);
    });
    document.querySelectorAll('[data-example-mode]').forEach(function (link) {
      var current = link.getAttribute('data-example-mode') === mode;
      link.classList.toggle('btn-secondary', current);
      link.classList.toggle('btn-outline-secondary', !current);
      if (current) {
        link.setAttribute('aria-current', 'true');
      }
    });
  });
}());

// Demos run without a server: requests to demo-api/ (Action::request() in the demos) are
// answered here with a message, and nothing is saved.
(function () {
  var send = window.fetch.bind(window);
  var liveValue = 42;
  var gaugeValues = {};
  var diagramStep = 0;
  window.fetch = function (resource, init) {
    var url = new URL(typeof resource === 'string' ? resource : resource.url, window.location.href);
    if (url.pathname.indexOf('/demo-api/') === -1) {
      return send(resource, init);
    }
    // A live gauge (Gauge::url()->refresh()): {"value": 81}, a value of its own that moves a little.
    if (url.pathname.indexOf('/demo-api/gauge/') !== -1) {
      var name = url.pathname.split('/').pop();
      gaugeValues[name] = Math.max(5, Math.min(98, (gaugeValues[name] || 60) + Math.round((Math.random() - 0.5) * 24)));
      return Promise.resolve(new Response(JSON.stringify({ value: gaugeValues[name] }), {
        status: 200, headers: { 'Content-Type': 'application/json' },
      }));
    }
    // A live diagram (Diagram::url()->refresh()): the order moves on a step each time, then
    // starts again.
    if (url.pathname.indexOf('/demo-api/diagram/') !== -1) {
      var steps = ['paid', 'stock', 'pack', 'ship', 'end'];
      diagramStep = (diagramStep + 1) % steps.length;
      return Promise.resolve(new Response(JSON.stringify({
        current: steps[diagramStep], done: steps.slice(0, diagramStep),
      }), { status: 200, headers: { 'Content-Type': 'application/json' } }));
    }
    // A live chart (Chart::url()->refresh()): a value that moves a little each time.
    if (url.pathname.indexOf('/demo-api/chart/') !== -1) {
      liveValue = Math.max(5, Math.min(95, liveValue + Math.round((Math.random() - 0.5) * 30)));
      return Promise.resolve(new Response(JSON.stringify({
        data: { labels: ['CPU'], datasets: [{ label: 'Load', data: [liveValue] }] },
      }), { status: 200, headers: { 'Content-Type': 'application/json' } }));
    }
    // A grid cell edit (Grid::inlineEdit()), a new grid row (Grid::addRows()) or a board move
    // is accepted quietly: the component announces it.
    var form = init && init.body instanceof FormData ? init.body : null;
    var edit = form !== null && (form.has('field') || form.has('column') || Array.from(form.keys()).some(function (key) {
      return key.indexOf('values[') === 0;
    }));
    // A new Gantt task (Gantt::createUrl()) needs an id.
    var created = /\/demo-api\/tasks$/.test(url.pathname);
    var body = edit ? '{}' : JSON.stringify(created
      ? { id: 'demo-' + Date.now(), message: 'Added. This demo has no server, so nothing was saved.' }
      : { message: 'Done. This demo has no server, so nothing was saved.' });
    return new Promise(function (resolve) {
      setTimeout(function () {
        resolve(new Response(body, { status: 200, headers: { 'Content-Type': 'application/json' } }));
      }, 300);
    });
  };
}());

// The File Manager's demo (FileManager::url('demo-api/elfinder')): elFinder's connector,
// answered in the browser from a sample folder kept in memory. elFinder talks to it with
// XMLHttpRequest (through jQuery), so requests to demo-api/elfinder are answered here.
// Browsing, the tree, search, info and previews work; changes are refused with a message.
(function () {
  var NOW = Math.floor(Date.UTC(2026, 10, 2, 9, 30) / 1000);
  var SVG = '<svg xmlns="http://www.w3.org/2000/svg" width="160" height="120" viewBox="0 0 160 120">'
    + '<rect width="160" height="120" rx="12" fill="#0d6efd"/><circle cx="52" cy="48" r="18" fill="#fff"/>'
    + '<path d="M20 104 62 66l22 20 22-26 34 44z" fill="#cfe2ff"/></svg>';
  var ENTRIES = [
    { path: '', name: 'Demo files', dir: true },
    { path: 'Documents', dir: true },
    { path: 'Images', dir: true },
    { path: 'Reports', dir: true },
    { path: 'Reports/2026', dir: true },
    { path: 'welcome.md', mime: 'text/x-markdown', content: '# Welcome\n\nThis folder lives in your browser: browse it, search it, preview the files.\nChanges are not saved: the demo has no server.\n' },
    { path: 'archive.zip', mime: 'application/zip', size: 482113 },
    { path: 'Documents/notes.txt', mime: 'text/plain', content: 'Meeting notes\n\n- Ship the File Manager theme\n- Check dark mode\n- Write the docs\n' },
    { path: 'Documents/budget.csv', mime: 'text/csv', content: 'Month,Budget,Spent\nJanuary,1200,1100\nFebruary,1200,1350\nMarch,1500,1420\n' },
    { path: 'Documents/contract.pdf', mime: 'application/pdf', size: 48213 },
    { path: 'Documents/letter.docx', mime: 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', size: 23140 },
    { path: 'Images/logo.svg', mime: 'image/svg+xml', content: SVG },
    { path: 'Reports/summary.pptx', mime: 'application/vnd.openxmlformats-officedocument.presentationml.presentation', size: 912004 },
    { path: 'Reports/2026/q1.xlsx', mime: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', size: 31877 },
    { path: 'Reports/2026/q2.xlsx', mime: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', size: 33104 },
  ];
  var REFUSED = 'This demo has no server, so nothing was saved.';

  var hash = function (path) {
    return 'l1_' + btoa(path === '' ? '/' : path).replace(/=+$/, '').replace(/\+/g, '-').replace(/\//g, '_');
  };
  var parentOf = function (path) {
    return path.indexOf('/') === -1 ? '' : path.slice(0, path.lastIndexOf('/'));
  };
  var byHash = {};
  ENTRIES.forEach(function (entry) { byHash[hash(entry.path)] = entry; });
  var children = function (path) {
    return ENTRIES.filter(function (entry) { return entry.path !== '' && parentOf(entry.path) === path; });
  };
  var info = function (entry) {
    var file = {
      name: entry.name || entry.path.split('/').pop(),
      hash: hash(entry.path),
      mime: entry.dir ? 'directory' : entry.mime,
      ts: NOW - ENTRIES.indexOf(entry) * 86400,
      size: entry.dir ? 0 : (entry.size || entry.content.length),
      read: 1,
      write: 1,
      locked: entry.path === '' ? 1 : 0,
    };
    if (entry.path === '') {
      file.volumeid = 'l1_';
      file.isroot = 1;
    } else {
      file.phash = hash(parentOf(entry.path));
    }
    if (entry.dir && children(entry.path).some(function (child) { return child.dir; })) {
      file.dirs = 1;
    }
    // Images are previewed from their own URL: no server to ask.
    if (entry.mime === 'image/svg+xml') {
      file.url = 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(entry.content);
    }
    return file;
  };
  var dirs = ENTRIES.filter(function (entry) { return entry.dir; });
  var options = {
    path: 'Demo files', url: '', tmbUrl: '', separator: '/', disabled: [], copyOverwrite: 1, uploadOverwrite: 1,
    uploadMaxSize: 2097152, uploadMaxConn: 1, archivers: { create: [], extract: [] },
  };

  // An answer to one connector command: [body, content type].
  var answer = function (params) {
    var cmd = params.get('cmd');
    var target = byHash[params.get('target')] || ENTRIES[0];
    switch (cmd) {
      case 'open': {
        var seen = {};
        var files = dirs.concat(children(target.path)).filter(function (entry) {
          var known = seen[entry.path];
          seen[entry.path] = true;
          return !known;
        }).map(info);
        var opened = { cwd: info(target), files: files, options: options };
        if (params.get('init')) {
          opened.api = '2.1';
          opened.uplMaxSize = '2M';
          opened.netDrivers = [];
        }
        return [opened];
      }
      case 'tree':
        return [{ tree: children(target.path).filter(function (entry) { return entry.dir; }).map(info) }];
      case 'parents':
        return [{ tree: dirs.map(info) }];
      case 'ls': {
        var list = {};
        children(target.path).forEach(function (entry) { list[hash(entry.path)] = info(entry).name; });
        return [{ list: list }];
      }
      case 'search': {
        var q = (params.get('q') || '').toLowerCase();
        return [{ files: ENTRIES.filter(function (entry) {
          return entry.path !== '' && info(entry).name.toLowerCase().indexOf(q) !== -1;
        }).map(info) }];
      }
      case 'info':
        return [{ files: params.getAll('targets[]').map(function (h) { return byHash[h]; }).filter(Boolean).map(info) }];
      case 'size': {
        var inside = ENTRIES.filter(function (entry) { return !entry.dir && (target.path === '' || entry.path.indexOf(target.path + '/') === 0 || entry === target); });
        return [{
          size: inside.reduce(function (sum, entry) { return sum + info(entry).size; }, 0),
          fileCnt: inside.length,
          dirCnt: dirs.length,
        }];
      }
      case 'get':
        return [{ content: target.content || '' }];
      case 'file':
        return [target.content || '', target.mime || 'application/octet-stream'];
      case 'dim':
        return [{ dim: '160x120' }];
      default:
        return [{ error: REFUSED }];
    }
  };

  var isDemo = function (url) {
    return new URL(url, window.location.href).pathname.indexOf('/demo-api/elfinder') !== -1;
  };
  var set = function (xhr, name, value) {
    Object.defineProperty(xhr, name, { value: value, configurable: true });
  };

  class DemoRequest extends window.XMLHttpRequest {
    open(method, url, ...rest) {
      this.demo = isDemo(url) ? { url: new URL(url, window.location.href) } : null;
      if (!this.demo) {
        super.open(method, url, ...rest);
      }
    }

    setRequestHeader(name, value) {
      if (!this.demo) {
        super.setRequestHeader(name, value);
      }
    }

    send(body) {
      if (!this.demo) {
        super.send(body);
        return;
      }
      var params = new URLSearchParams(this.demo.url.search);
      if (body instanceof FormData) {
        body.forEach(function (value, key) { params.append(key, value); });
      } else if (typeof body === 'string') {
        new URLSearchParams(body).forEach(function (value, key) { params.append(key, value); });
      }
      var result = answer(params);
      var type = result[1] || 'application/json';
      var text = result[1] === undefined ? JSON.stringify(result[0]) : result[0];
      this.demo.type = type;
      var response = text;
      if (this.responseType === 'arraybuffer') {
        response = new TextEncoder().encode(text).buffer;
      } else if (this.responseType === 'blob') {
        response = new Blob([text], { type: type });
      } else if (this.responseType === 'json') {
        response = JSON.parse(text);
      }
      var xhr = this;
      setTimeout(function () {
        set(xhr, 'readyState', 4);
        set(xhr, 'status', 200);
        set(xhr, 'statusText', 'OK');
        set(xhr, 'response', response);
        set(xhr, 'responseURL', xhr.demo.url.href);
        if (xhr.responseType === '' || xhr.responseType === 'text') {
          set(xhr, 'responseText', text);
        }
        ['readystatechange', 'load', 'loadend'].forEach(function (name) {
          xhr.dispatchEvent(new Event(name));
        });
      }, 150);
    }

    abort() {
      if (!this.demo) {
        super.abort();
      }
    }

    getResponseHeader(name) {
      if (!this.demo) {
        return super.getResponseHeader(name);
      }
      return name.toLowerCase() === 'content-type' ? this.demo.type : null;
    }

    getAllResponseHeaders() {
      return this.demo ? 'content-type: ' + this.demo.type + '\r\n' : super.getAllResponseHeaders();
    }
  }

  window.XMLHttpRequest = DemoRequest;
}());
