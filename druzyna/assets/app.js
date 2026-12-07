(function () {
  'use strict';
  var root = document.documentElement;
  var $ = function (s, c) { return (c || document).querySelector(s); };
  var $$ = function (s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); };
  function store(k, v) { try { if (v === undefined) return localStorage.getItem(k); localStorage.setItem(k, v); } catch (e) {} return null; }

  // ---- Motyw jasny/ciemny ----
  var saved = store('theme');
  if (saved) root.setAttribute('data-theme', saved);
  var tt = $('[data-theme-toggle]');
  if (tt) tt.addEventListener('click', function () {
    var dark = root.getAttribute('data-theme') === 'dark' ||
      (!root.getAttribute('data-theme') && matchMedia('(prefers-color-scheme: dark)').matches);
    var next = dark ? 'light' : 'dark';
    root.setAttribute('data-theme', next);
    store('theme', next);
  });

  // ---- Menu mobilne ----
  var burger = $('[data-burger]'), nav = $('#nav');
  if (burger && nav) burger.addEventListener('click', function () {
    var open = nav.classList.toggle('open');
    burger.setAttribute('aria-expanded', open);
  });

  // ---- Komunikaty znikają same ----
  $$('.flash.ok').forEach(function (f) {
    setTimeout(function () { f.classList.add('out'); setTimeout(function () { f.remove(); }, 450); }, 4500);
  });

  // ---- Potwierdzenie usuwania ----
  $$('form[data-confirm]').forEach(function (f) {
    f.addEventListener('submit', function (e) { if (!confirm(f.getAttribute('data-confirm'))) e.preventDefault(); });
  });

  // ---- Odliczanie do meczu ----
  $$('[data-countdown]').forEach(function (el) {
    var t = new Date(el.getAttribute('data-countdown')).getTime();
    function tick() {
      var d = t - Date.now();
      if (d <= 0) { el.textContent = 'Mecz trwa lub już się odbył'; return; }
      var days = Math.floor(d / 864e5), h = Math.floor(d % 864e5 / 36e5), m = Math.floor(d % 36e5 / 6e4);
      el.textContent = 'Za ' + (days ? days + ' d ' : '') + h + ' godz. ' + m + ' min';
    }
    tick(); setInterval(tick, 30000);
  });

  // ---- Tabele: wyszukiwanie, sortowanie, filtrowanie ----
  function norm(s) { return s.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/ł/g, 'l'); }
  $$('table.data-table').forEach(function (table) {
    var tbody = table.tBodies[0], rows = $$('tr', tbody).filter(function (r) { return r.cells.length > 1; });
    var wrap = table.closest('.table-scroll'), empty = wrap && wrap.nextElementSibling;
    var tb = table.id ? $('[data-filter-target="' + table.id + '"]') : null;
    var group = '', query = '';

    // pole wyszukiwania
    var ph = table.getAttribute('data-search');
    if (ph) {
      if (!tb) { tb = document.createElement('div'); tb.className = 'toolbar'; wrap.parentNode.insertBefore(tb, wrap); }
      var inp = document.createElement('input');
      inp.type = 'search'; inp.placeholder = ph; inp.setAttribute('aria-label', ph);
      tb.insertBefore(inp, tb.firstChild);
      inp.addEventListener('input', function () { query = norm(inp.value.trim()); apply(); });
    }
    function apply() {
      var shown = 0;
      rows.forEach(function (r) {
        var ok = (!group || r.getAttribute('data-group') === group) && (!query || norm(r.textContent).indexOf(query) > -1);
        r.hidden = !ok; if (ok) shown++;
      });
      if (empty && empty.hasAttribute('data-empty')) empty.hidden = shown > 0;
    }
    // chipsy filtrujące
    if (tb) $$('[data-chips] .chip', tb).forEach(function (c) {
      c.addEventListener('click', function () {
        $$('[data-chips] .chip', tb).forEach(function (x) { x.classList.remove('on'); });
        c.classList.add('on'); group = c.getAttribute('data-val'); apply();
      });
    });
    // sortowanie po kliknięciu nagłówka
    function val(r, i, type) {
      var c = r.cells[i], v = c.hasAttribute('data-sort') ? c.getAttribute('data-sort') : c.textContent.trim();
      if (type === 'num') { var n = parseFloat(String(v).replace(',', '.').replace(/[^\d.\-]/g, '')); return isNaN(n) ? -Infinity : n; }
      return type === 'date' ? v : norm(v);
    }
    function sort(i, dir) {
      var type = table.tHead.rows[0].cells[i].getAttribute('data-type') || 'text';
      rows.sort(function (a, b) {
        var x = val(a, i, type), y = val(b, i, type);
        return (x > y ? 1 : x < y ? -1 : 0) * dir;
      }).forEach(function (r) { tbody.appendChild(r); });
      $$('th', table.tHead).forEach(function (th, j) {
        if (j === i) th.setAttribute('aria-sort', dir > 0 ? 'ascending' : 'descending'); else th.removeAttribute('aria-sort');
      });
    }
    $$('th', table.tHead).forEach(function (th, i) {
      if (th.classList.contains('nosort')) return;
      th.setAttribute('tabindex', '0');
      function go() {
        var dir = th.getAttribute('aria-sort') === 'ascending' ? -1 :
          (th.getAttribute('aria-sort') === 'descending' ? 1 : (th.getAttribute('data-type') === 'num' ? -1 : 1));
        sort(i, dir);
      }
      th.addEventListener('click', go);
      th.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); go(); } });
    });
    var initial = table.getAttribute('data-sort-col');
    if (initial !== null) sort(parseInt(initial, 10), 1);
  });
})();
