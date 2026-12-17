// Order form: category → service pickers, live price, search
(function () {
  const P = window.PANEL;
  const form = document.getElementById('orderForm');
  if (P && form) {
    const $ = id => document.getElementById(id);
    const cat = $('category'), svc = $('service'), info = $('svcInfo'), qty = $('quantity'),
          charge = $('charge'), search = $('svcSearch'), comments = $('comments'),
          qtyWrap = $('qtyWrap'), comWrap = $('commentsWrap');
    const byId = Object.fromEntries(P.services.map(s => [s.id, s]));
    const cats = [...new Set(P.services.map(s => s.cat))];
    const fmt = n => P.currency + (Math.round(n * 100) / 100).toFixed(2);
    const fmtRate = n => P.currency + n.toFixed(4).replace(/0{1,2}$/, '');
    const esc = t => String(t).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

    const catLogo = Object.fromEntries(P.services.map(s => [s.cat, s.catLogo]));
    function fillCats(list) {
      cat.innerHTML = list.map(c => `<option data-logo="${esc(catLogo[c])}">${esc(c)}</option>`).join('');
    }
    const sort = $('svcSort');
    const orders = {
      low: (a, b) => a.rate - b.rate || a.id - b.id,
      high: (a, b) => b.rate - a.rate || a.id - b.id,
      new: (a, b) => (a.added < b.added) - (a.added > b.added) || b.id - a.id,
    };
    function fillServices(list) {
      list = [...list].sort(orders[sort.value] || ((a, b) => a.id - b.id));
      svc.innerHTML = list.map(s => `<option value="${s.id}" data-logo="${esc(s.logo)}" data-label="${esc(s.name)}" data-note="${fmtRate(s.rate)}">${s.id} · ${esc(s.name)} · ${fmtRate(s.rate)} per 1,000</option>`).join('');
      fit();
      update();
    }
    // Start at the smallest order when a service needs more than what is typed.
    function fit() { const s = current(); if (s && (!qty.value || +qty.value < s.min)) qty.value = s.min; }
    function byCat() { fillServices(P.services.filter(s => s.cat === cat.value)); }

    function current() { return byId[svc.value]; }
    function isComments(s) { return /comment/i.test(s.type || ''); }
    function isPackage(s) { return /package/i.test(s.type || ''); }

    function update() {
      const s = current();
      if (!s) { info.textContent = ''; charge.textContent = fmt(0); note.hidden = true; button.disabled = true; return; }
      const c = isComments(s), pkg = isPackage(s);
      qtyWrap.hidden = c || pkg; comWrap.hidden = !c;
      qty.min = s.min; qty.max = s.max; qty.required = !(c || pkg);
      info.innerHTML = `Service ${s.id}. ${fmtRate(s.rate)} per 1,000. Min ${s.min.toLocaleString()}, max ${s.max.toLocaleString()}.` +
        (s.refill ? ' Refill available.' : '') + (s.desc ? `\n\n${esc(s.desc)}` : '');
      let n = c ? comments.value.split('\n').filter(l => l.trim()).length : (pkg ? 1000 : +qty.value || 0);
      charge.textContent = fmt(s.rate * n / 1000);
      check(s, n, c, pkg);
    }

    // Say why an order can't be placed and hold the button. The server checks the same rules.
    const note = $('orderNote'), button = form.querySelector('button.btn'), loaded = Date.now();
    function check(s, n, c, pkg) {
      const left = Math.ceil((P.wait[s.id] || 0) - (Date.now() - loaded) / 1000);
      const unit = c ? ' comments' : '';
      let text = '';
      if (left > 0) text = 'You ordered this service recently. You can order it again in ' + (left > 60 ? Math.ceil(left / 60) + ' minutes' : left + (left === 1 ? ' second' : ' seconds')) + '.';
      else if (!pkg && n > s.max) text = 'That is over the limit. You can order at most ' + s.max.toLocaleString() + unit + ' at a time.';
      note.textContent = text;
      note.hidden = !text;
      button.disabled = !!text;
    }
    setInterval(() => { if (P.wait[svc.value]) update(); }, 1000);

    cat.addEventListener('change', byCat);
    svc.addEventListener('change', () => { fit(); update(); });
    qty.addEventListener('input', update);
    comments.addEventListener('input', update);
    const refresh = () => {
      const q = search.value.trim().toLowerCase();
      if (!q) { const was = cat.value; fillCats(cats); if (cats.includes(was)) cat.value = was; byCat(); return; }
      const words = q.split(/\s+/);
      const hits = P.services.filter(s => words.every(w => (s.id + ' ' + s.name + ' ' + s.cat).toLowerCase().includes(w)));
      fillCats([...new Set(hits.map(s => s.cat))]);
      fillServices(hits);
    };
    search.addEventListener('input', refresh);
    sort.addEventListener('change', refresh);

    fillCats(cats);
    const pre = byId[P.preselect];
    if (pre) { cat.value = pre.cat; byCat(); svc.value = pre.id; if (P.quantity) qty.value = P.quantity; fit(); update(); } else byCat();
  }

  // Price calculator on the home page
  const calc = document.getElementById('calc');
  if (calc) {
    const sel = document.getElementById('calcService'), qty = document.getElementById('calcQty'),
          price = document.getElementById('calcPrice'), note = document.getElementById('calcNote');
    const show = () => {
      const d = sel.selectedOptions[0].dataset, n = +qty.value, min = +d.min, max = +d.max;
      qty.min = min; qty.max = max;
      const ok = Number.isInteger(n) && n >= min && n <= max;
      const p = d.rate * n / 1000;
      price.textContent = !ok ? '–' : p < 0.01 ? 'under ' + price.dataset.currency + '0.01' : price.dataset.currency + p.toFixed(2);
      note.textContent = ok ? 'For ' + d.name + ', the lowest price in this category.'
        : 'Enter a quantity from ' + min.toLocaleString() + ' to ' + max.toLocaleString() + '.';
    };
    sel.addEventListener('change', show);
    qty.addEventListener('input', show);
    show();
  }

  const cash = (currency, n) => n < 0.01 ? 'under ' + currency + '0.01' : currency + n.toFixed(2);

  // Price on a single service's page
  const one = document.getElementById('serviceCalc');
  if (one) {
    const qty = one.querySelector('[name=quantity]'), out = one.querySelector('strong');
    const show = () => { out.textContent = qty.value && qty.validity.valid ? cash(one.dataset.currency, one.dataset.rate * qty.value / 1000) : '–'; };
    qty.addEventListener('input', show);
    show();
  }

  // Calculator that compares the cheapest services (YouTube on the home page, any platform on its own page)
  document.querySelectorAll('.compare').forEach(box => {
    const d = JSON.parse(box.querySelector('script').textContent), kind = box.querySelector('.c-kind'), qty = box.querySelector('.c-qty'),
          note = box.querySelector('.c-note'), table = box.querySelector('table'), body = box.querySelector('tbody');
    const link = (href, text) => { const a = document.createElement('a'); a.href = href; a.textContent = text; return a; };
    const row = (s, n) => {
      const tr = document.createElement('tr');
      const cells = [link(d.service + s.id, s.name), d.currency + s.rate.toFixed(4).replace(/0{1,2}$/, ''), cash(d.currency, s.rate * n / 1000), link(d.order + s.id + '&quantity=' + n, 'Order')];
      cells.forEach((c, i) => { const td = tr.insertCell(); td.append(c); if (i) td.className = i === 1 ? 'r opt' : 'r'; });
      cells[3].setAttribute('aria-label', 'Order ' + s.name);
      return tr;
    };
    const show = () => {
      const n = +qty.value, all = d.services.filter(s => s.kind === kind.value), label = kind.value === 'Watch time' ? 'hours of watch time' : kind.value.toLowerCase();
      const whole = Number.isInteger(n) && n > 0;
      const fits = whole ? all.filter(s => n >= s.min && n <= s.max).sort((a, b) => a.rate - b.rate) : [];
      body.replaceChildren(...fits.slice(0, 5).map(s => row(s, n)));
      table.hidden = !fits.length;
      if (fits.length) {
        note.innerHTML = '<strong></strong> <span></span>';
        note.firstChild.textContent = cash(d.currency, fits[0].rate * n / 1000);
        note.lastChild.textContent = 'is the lowest price for ' + n.toLocaleString() + (label === 'other' ? '' : ' ' + label) + '.';
      } else {
        const lo = Math.min(...all.map(s => s.min)), hi = Math.max(...all.map(s => s.max));
        note.textContent = !whole ? 'Enter a whole number.' : n < lo ? 'The smallest order is ' + lo.toLocaleString() + '.'
          : n > hi ? 'The largest order is ' + hi.toLocaleString() + '.' : 'No service takes exactly this amount. Try a different one.';
      }
    };
    // Comments are sold in small numbers, so start lower when 1,000 is too many.
    const start = () => {
      const all = d.services.filter(s => s.kind === kind.value), n = +qty.value;
      if (!all.some(s => n >= s.min && n <= s.max)) qty.value = Math.min(Math.max(...all.map(s => s.max)), Math.max(Math.min(...all.map(s => s.min)), 100));
      show();
    };
    kind.addEventListener('change', start);
    qty.addEventListener('input', show);
    start();
  });

  // Copy buttons
  document.querySelectorAll('[data-copy]').forEach(b => b.addEventListener('click', async () => {
    try { await navigator.clipboard.writeText(b.dataset.copy); b.textContent = 'Copied'; }
    catch { b.textContent = 'Select and copy it by hand'; }
    setTimeout(() => { b.textContent = 'Copy'; }, 2500);
  }));

  // Crypto deposit: reload when the status changes
  const dep = document.getElementById('deposit');
  if (dep && !['Paid', 'Rejected'].includes(dep.dataset.status)) setInterval(async () => {
    try {
      const r = await fetch(dep.dataset.url, { cache: 'no-store' });
      if ((await r.json()).status !== dep.dataset.status) location.reload();
    } catch { /* try again next time */ }
  }, 16000);

  // Help center search
  const hs = document.getElementById('helpSearch');
  if (hs) hs.addEventListener('input', () => {
    const words = hs.value.trim().toLowerCase().split(/\s+/);
    let any = false;
    document.querySelectorAll('.help-topic').forEach(topic => {
      let shown = false;
      topic.querySelectorAll('details').forEach(x => { x.hidden = !words.every(w => x.textContent.toLowerCase().includes(w)); if (!x.hidden) shown = any = true; });
      topic.hidden = !shown;
    });
    document.getElementById('helpNone').hidden = any;
  });

  // Simple filter for the public services table
  const ts = document.getElementById('tableSearch');
  if (ts) {
   const apply = () => {
    const words = ts.value.trim().toLowerCase().split(/\s+/);
    let total = 0;
    document.querySelectorAll('.svc-table tbody').forEach(group => {
      let shown = 0;
      group.querySelectorAll('tr[data-search]').forEach(tr => {
        const text = tr.dataset.search.toLowerCase();
        tr.hidden = !words.every(w => text.includes(w));
        if (!tr.hidden) shown++;
      });
      group.hidden = !shown; // hide the category heading when nothing in it matches
      total += shown;
    });
    document.getElementById('noMatch').hidden = total > 0;
    document.getElementById('serviceCount').textContent = total.toLocaleString();
    document.getElementById('serviceWord').textContent = total === 1 ? 'service' : 'services';
   };
   ts.addEventListener('input', apply);
   if (ts.value) apply();

   // Dropdowns and the checkbox reload the list; leave unused ones out of the address.
   const f = document.getElementById('serviceFilters');
   const go = () => {
     const p = new URLSearchParams([...new FormData(f)].filter(([, v]) => v));
     location.href = location.pathname + (p.size ? '?' + p : '');
   };
   f.addEventListener('change', ev => { if (ev.target !== ts) go(); });
   f.addEventListener('submit', ev => { ev.preventDefault(); go(); });
  }
})();
