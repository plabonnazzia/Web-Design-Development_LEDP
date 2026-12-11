/* =========================================================
   Day 25 - todo app with localStorage
   State lives in ONE array; the DOM is a render of that array.
   ========================================================= */

(function () {
  'use strict';

  const STORAGE_KEY = 'day25.todos';

  // ---------- storage helpers (JSON + try/catch: storage can be blocked) ----------
  function loadTodos() {
    try {
      const raw = localStorage.getItem(STORAGE_KEY);
      if (!raw) {
        return seedTodos(); // first visit
      }
      const parsed = JSON.parse(raw);
      return Array.isArray(parsed) ? parsed : seedTodos();
    } catch (error) {
      console.warn('localStorage unavailable, starting empty:', error);
      return [];
    }
  }

  function saveTodos() {
    try {
      localStorage.setItem(STORAGE_KEY, JSON.stringify(todos));
    } catch (error) {
      console.warn('Could not save todos:', error);
    }
  }

  // Obviously demo tasks so a first-time visitor sees something useful
  function seedTodos() {
    return [
      { id: makeId(), text: 'Finish Day 25 exercises', done: false },
      { id: makeId(), text: 'Review Day 19 array methods', done: true },
      { id: makeId(), text: 'Style the Day 12 landing page again', done: false }
    ];
  }

  function makeId() {
    // crypto.randomUUID is the modern choice; fallback for older browsers
    if (window.crypto && typeof crypto.randomUUID === 'function') {
      return crypto.randomUUID();
    }
    return 'todo-' + Date.now() + '-' + Math.random().toString(16).slice(2);
  }

  // ---------- state ----------
  let todos = loadTodos();
  let filter = 'all'; // 'all' | 'active' | 'done'

  // ---------- elements ----------
  const form = document.getElementById('todo-form');
  const input = document.getElementById('todo-input');
  const list = document.getElementById('todo-list');
  const count = document.getElementById('todo-count');
  const clearDone = document.getElementById('clear-done');
  const filterButtons = document.querySelectorAll('.filter');

  // ---------- rendering ----------
  function visibleTodos() {
    if (filter === 'active') {
      return todos.filter((t) => !t.done);
    }
    if (filter === 'done') {
      return todos.filter((t) => t.done);
    }
    return todos;
  }

  function buildItem(todo) {
    const li = document.createElement('li');
    if (todo.done) {
      li.classList.add('done');
    }

    const checkbox = document.createElement('input');
    checkbox.type = 'checkbox';
    checkbox.checked = todo.done;
    checkbox.setAttribute('aria-label', 'Mark done: ' + todo.text);
    checkbox.addEventListener('change', function () {
      toggleTodo(todo.id);
    });

    const span = document.createElement('span');
    span.className = 'todo-text';
    span.textContent = todo.text; // safe: plain text, even if it contains "<b>"

    const del = document.createElement('button');
    del.type = 'button';
    del.className = 'del-btn';
    del.textContent = '×';
    del.setAttribute('aria-label', 'Delete task: ' + todo.text);
    del.addEventListener('click', function () {
      deleteTodo(todo.id);
    });

    li.append(checkbox, span, del);
    return li;
  }

  function render() {
    list.replaceChildren(); // clear (modern alternative to innerHTML = '')

    const visible = visibleTodos();
    if (visible.length === 0) {
      const empty = document.createElement('li');
      empty.className = 'empty-note';
      empty.textContent = filter === 'all'
        ? 'No tasks yet — add one above.'
        : 'Nothing matches this filter.';
      list.append(empty);
    } else {
      visible.forEach(function (todo) {
        list.append(buildItem(todo));
      });
    }

    const active = todos.filter((t) => !t.done).length;
    count.textContent = active + (active === 1 ? ' task left' : ' tasks left');
  }

  // ---------- mutations (each one saves + re-renders) ----------
  function addTodo(text) {
    todos.push({ id: makeId(), text: text, done: false });
    saveTodos();
    render();
  }

  function toggleTodo(id) {
    todos = todos.map(function (t) {
      return t.id === id ? { ...t, done: !t.done } : t;
    });
    saveTodos();
    render();
  }

  function deleteTodo(id) {
    todos = todos.filter((t) => t.id !== id);
    saveTodos();
    render();
  }

  // ---------- events ----------
  form.addEventListener('submit', function (event) {
    event.preventDefault();
    const text = input.value.trim();
    if (text === '') {
      return;
    }
    addTodo(text);
    input.value = '';
    input.focus();
  });

  // One listener on the container survives every re-render (delegation)
  filterButtons.forEach(function (button) {
    button.addEventListener('click', function () {
      filter = button.dataset.filter;
      filterButtons.forEach((b) => {
        b.classList.toggle('active', b === button);
        b.setAttribute('aria-pressed', String(b === button));
      });
      render();
    });
  });

  clearDone.addEventListener('click', function () {
    todos = todos.filter((t) => !t.done);
    saveTodos();
    render();
  });

  render();
})();
