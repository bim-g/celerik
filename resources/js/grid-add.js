// New rows (Grid::addRows()), with the inline editors (Column::editable()). The Add row button
// opens a row at the top of the table, with a labelled field per editable column and Save and
// Cancel buttons. Enter or Save checks every value as Editor::parse() checks it on the server,
// then sends them as a form-encoded POST: `values[field]` for each editable column, with
// `_method` and the CSRF token of the inline editor. A refused value keeps the row open, with
// the message under its field. Escape or Cancel removes the row, and focus goes back to the
// button. Controls are built with DOM methods (CSP).
import { rowActionsHtml, rowCheckboxHtml } from './action.js';
import {
  checkValue, control, editableCellHtml, editValue, read, readAnswer, toText, typed,
} from './grid-edit.js';

let fields = 0;

function name(template, column, rowTitle) {
  return template.replaceAll('{column}', column.title).replaceAll('{row}', rowTitle);
}

// The data-value of a client-side cell, as Grid::filterValue() and Grid::totalValue() write it.
function dataValue(column, value) {
  const type = column.filter?.type;
  if (type && type !== 'text') {
    return typeof value === 'boolean' ? (value ? '1' : '0') : toText(value);
  }
  if (column.total) {
    const number = typeof value === 'number' ? value : Number(String(value ?? '').trim());
    return value === null || value === undefined || String(value).trim() === '' || !Number.isFinite(number)
      ? null
      : String(number);
  }
  return null;
}

// A saved row of a client-side grid, with the cells PHP writes in Grid::render().
export function rowNode(row, options) {
  const tr = document.createElement('tr');
  const cell = (className, html) => {
    const td = document.createElement('td');
    if (className) {
      td.className = className;
    }
    td.innerHTML = html;
    tr.append(td);
    return td;
  };
  const titleField = options.rowTitle ?? (options.columns ?? []).find((column) => column.editor)?.field;
  if (options.selection) {
    cell('caelrik-grid-select', rowCheckboxHtml(options.selection, row, options.rowTitle));
  }
  for (const column of options.columns ?? []) {
    const value = read(row, column.field);
    if (column.editor && options.edit) {
      const td = cell('caelrik-grid-editable', editableCellHtml(column, row, options.edit, titleField));
      td.dataset.value = dataValue(column, value) ?? editValue(column.editor, value);
      continue;
    }
    const td = cell('', '');
    td.textContent = toText(value);
    const data = dataValue(column, value);
    if (data !== null) {
      td.dataset.value = data;
    }
  }
  if ((options.actions ?? []).length > 0) {
    cell('caelrik-grid-actions', rowActionsHtml(options.actions, row, options.rowTitle));
  }
  return tr;
}

// A refused value's message: {errors: {field: ['...']}} (InvalidNewRow), or Laravel's
// {errors: {'values.field': ['...']}}.
function refusal(answer, field) {
  const errors = answer?.errors?.[field] ?? answer?.errors?.[`values.${field}`];
  const first = Array.isArray(errors) ? errors[0] : errors;
  return typeof first === 'string' && first !== '' ? first : null;
}

// options.fetch and options.notify: for tests and custom UIs.
export function enableAddRows(grid, element, options, deps = {}) {
  const { add, edit } = options;
  const editable = (options.columns ?? []).filter((column) => column.editor);
  const button = [...document.querySelectorAll('[data-caelrik-grid-add]')]
    .find((candidate) => candidate.dataset.caelrikGridAdd === element.id);
  if (!add || !edit || editable.length === 0 || !button) {
    return;
  }
  const labels = { ...edit.labels, ...add.labels };
  const serverSide = Boolean(options.url);
  const send = deps.fetch ?? ((...args) => fetch(...args));
  const notify = deps.notify ?? (async (type, message) => (await import('./notification.js')).notify(type, message));
  const columnCount = (options.columns ?? []).length;
  const dataStart = options.selection ? 1 : 0;
  const actionsIndex = (options.actions ?? []).length > 0 ? dataStart + columnCount : -1;

  const status = document.createElement('div');
  status.className = 'visually-hidden';
  status.setAttribute('role', 'status');
  grid.table().container().append(status);
  const announce = (text) => {
    status.textContent = '';
    setTimeout(() => { status.textContent = text; }, 50);
  };

  let draft = null;

  const setError = (field, message) => {
    field.control.classList.toggle('is-invalid', Boolean(message));
    if (message) {
      field.control.setAttribute('aria-invalid', 'true');
    } else {
      field.control.removeAttribute('aria-invalid');
    }
    field.error.textContent = message ?? '';
  };

  // The row's cells, for the columns shown: the fields, then Save and Cancel in the actions
  // cell, or the last one. Painted again after each draw, which empties the table body.
  const paint = () => {
    if (!draft) {
      return;
    }
    const cells = new Map();
    for (const index of grid.columns().indexes().toArray()) {
      if (!grid.column(index).visible()) {
        continue;
      }
      const td = document.createElement('td');
      const column = index >= dataStart ? (options.columns ?? [])[index - dataStart] : undefined;
      const field = column ? draft.fields.get(column.field) : undefined;
      if (field) {
        td.append(field.wrapper);
      }
      cells.set(index, td);
    }
    const tds = [...cells.values()];
    (cells.get(actionsIndex) ?? tds[tds.length - 1])?.append(draft.buttons);
    draft.tr.replaceChildren(...tds);
    const body = element.tBodies[0];
    if (body && body.firstElementChild !== draft.tr) {
      body.prepend(draft.tr);
    }
  };

  const close = (refocus) => {
    draft?.tr.remove();
    draft = null;
    if (refocus) {
      button.focus();
    }
  };

  const save = async () => {
    const current = draft;
    if (!current || current.saving) {
      return;
    }
    const values = {};
    let invalid = null;
    for (const [field, entry] of current.fields) {
      const raw = entry.control.value;
      const value = entry.column.editor.type === 'text' ? raw.trim() : raw;
      const problem = entry.control.validity?.badInput ? labels.invalid : checkValue(entry.column.editor, value, labels);
      setError(entry, problem);
      invalid ??= problem ? entry : null;
      values[field] = value;
    }
    if (invalid) {
      invalid.control.focus();
      return;
    }

    const headers = { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' };
    const body = new FormData();
    Object.entries(values).forEach(([field, value]) => body.append(`values[${field}]`, value));
    if (add.method !== 'POST') {
      body.append('_method', add.method);
    }
    if (edit.csrf) {
      body.append(edit.csrf.field, edit.csrf.token);
      headers[edit.csrf.header] = edit.csrf.token;
    }

    current.saving = true;
    current.tr.setAttribute('aria-busy', 'true');
    let detail;
    try {
      const response = await send(new URL(add.url, document.baseURI).href, {
        method: 'POST', headers, body, credentials: 'same-origin',
      });
      const answer = await readAnswer(response);
      if (response.ok) {
        const row = answer?.data && typeof answer.data === 'object'
          ? answer.data
          : Object.fromEntries([...current.fields].map(([field, entry]) => [field, typed(entry.column.editor, values[field])]));
        close(true);
        if (serverSide) {
          grid.ajax.reload(null, false);
        } else {
          grid.row.add(rowNode(row, options)).draw(false);
        }
        if (typeof answer?.message === 'string' && answer.message !== '') {
          await notify('success', answer.message);
        } else {
          announce(labels.added);
        }
        detail = { ok: true, status: response.status, data: row };
      } else {
        let first = null;
        for (const [field, entry] of current.fields) {
          const message = refusal(answer, field);
          setError(entry, message);
          first ??= message ? entry : null;
        }
        if (!first) {
          first = current.fields.values().next().value;
          const message = typeof answer?.message === 'string' && answer.message !== '' ? answer.message : labels.addFailed;
          setError(first, message);
        }
        first.control.focus();
        detail = { ok: false, status: response.status, data: answer };
      }
    } catch (error) {
      const first = current.fields.values().next().value;
      setError(first, labels.addFailed);
      first.control.focus();
      detail = { ok: false, status: 0, data: null, error };
    } finally {
      current.saving = false;
      current.tr.removeAttribute('aria-busy');
    }
    element.dispatchEvent(new CustomEvent('caelrik:add', { bubbles: true, detail }));
  };

  const open = () => {
    if (draft) {
      draft.fields.values().next().value.control.focus();
      return;
    }
    const entries = editable.map((column) => {
      const field = control(column.editor, '', labels);
      field.setAttribute('aria-label', name(labels.editField, column, labels.newRow));
      const error = document.createElement('div');
      fields += 1;
      error.id = `caelrik-add-error-${fields}`;
      error.className = 'invalid-feedback';
      field.setAttribute('aria-describedby', error.id);
      const wrapper = document.createElement('div');
      wrapper.className = 'caelrik-grid-editor';
      wrapper.append(field, error);
      return [column.field, { column, control: field, error, wrapper }];
    });

    const saveButton = document.createElement('button');
    saveButton.type = 'button';
    saveButton.className = 'btn btn-primary btn-sm';
    saveButton.textContent = labels.saveRow;
    saveButton.addEventListener('click', save);
    const cancelButton = document.createElement('button');
    cancelButton.type = 'button';
    cancelButton.className = 'btn btn-outline-secondary btn-sm';
    cancelButton.textContent = labels.cancelRow;
    cancelButton.addEventListener('click', () => close(true));
    const buttons = document.createElement('div');
    buttons.className = 'caelrik-grid-new-buttons';
    buttons.append(saveButton, cancelButton);

    const tr = document.createElement('tr');
    tr.className = 'caelrik-grid-new';
    tr.addEventListener('keydown', (event) => {
      if (event.key === 'Escape') {
        event.preventDefault();
        event.stopPropagation();
        close(true);
      } else if (event.key === 'Enter' && event.target.closest('.caelrik-grid-editor')) {
        event.preventDefault();
        save();
      }
    });

    draft = {
      tr, fields: new Map(entries), buttons, saving: false,
    };
    paint();
    entries[0][1].control.focus();
  };

  grid.on('draw', paint);
  grid.on('column-visibility', paint);
  button.addEventListener('click', open);
  button.closest('.caelrik-grid-add-bar')?.removeAttribute('hidden');
}
