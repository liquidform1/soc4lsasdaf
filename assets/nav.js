(function () {
  'use strict';
  var SHOW_FOR = 550;
  var still = window.matchMedia('(prefers-reduced-motion: reduce)');
  var page = new AbortController();
  var request = null, posting = false, shown = address(location);

  function address(u) { return u.pathname + u.search; }
  function styles(doc) { var l = doc.querySelector('link[rel=stylesheet]'); return l ? l.getAttribute('href') : ''; }
  function wait(ms) { return new Promise(function (r) { setTimeout(r, ms); }); }
  function begin() {
    page = new AbortController();
    window.startPickers(page.signal);
    window.startPage(page.signal);
  }

  var loader = document.createElement('div');
  loader.className = 'loader';
  loader.innerHTML = '<div class="ring"><canvas width="520" height="520"></canvas><span class="ring-text">Loading<i>.</i><i>.</i><i>.</i></span></div>';
  loader.setAttribute('aria-hidden', 'true');
  var said = document.createElement('p');
  said.className = 'sr-only';
  said.setAttribute('role', 'status');
  document.body.append(loader, said);
  var ctx = loader.querySelector('canvas').getContext('2d');

  var SHAPES = [
    ['#0b2a9c', '#1746d1', '#5f8dff', 196, -0.35, [[3, 9, 1.3], [5, 6, -1.7], [8, 2.5, 2.3]]],
    ['#22c9f2', '#0b7fd6', '#b5f1ff', 198, 0.42, [[4, 9, -1.1], [6, 5, 1.9], [9, 2.5, -2.6]]],
    ['#5fe3e0', '#1aa3c4', '#d3fffb', 194, -0.5, [[3, 11, 1.6], [7, 4, -1.4], [5, 4, 2.1]]],
    ['#1d4ed8', '#3b9bff', '#a9d4ff', 186, 0.3, [[4, 8, 1.5], [7, 4.5, -2], [10, 2, 1.2]]]
  ];
  function drawRing(t) {
    ctx.clearRect(0, 0, 520, 520);
    ctx.lineWidth = 2.5;
    SHAPES.forEach(function (s, n) {
      ctx.beginPath();
      for (var i = 0; i < 180; i++) {
        var a = i / 180 * Math.PI * 2, r = s[3];
        s[5].forEach(function (w, k) { r += w[1] * Math.sin(w[0] * a + w[2] * t + n * 1.9 + k * 2.4); });
        ctx.lineTo(260 + Math.cos(a + s[4] * t) * r, 260 + Math.sin(a + s[4] * t) * r);
      }
      ctx.closePath();
      var turn = t * 0.8 + n * 1.7, x = Math.cos(turn) * 210, y = Math.sin(turn) * 210;
      var fill = ctx.createLinearGradient(260 - x, 260 - y, 260 + x, 260 + y);
      fill.addColorStop(0.15, s[0]);
      fill.addColorStop(0.85, s[1]);
      ctx.fillStyle = fill;
      ctx.strokeStyle = s[2];
      ctx.fill();
      ctx.stroke();
    });
    ctx.beginPath();
    ctx.arc(260, 260, 138, 0, Math.PI * 2);
    ctx.fillStyle = '#02050c';
    ctx.strokeStyle = '#a9d4ff';
    ctx.fill();
    ctx.stroke();
  }
  var spinning = 0;
  function spin(now) { drawRing(now / 1000); spinning = requestAnimationFrame(spin); }
  function ring(on) {
    document.body.classList.toggle('loading', on);
    cancelAnimationFrame(spinning);
    if (on && still.matches) drawRing(1);
    else if (on) spinning = requestAnimationFrame(spin);
    said.textContent = on ? 'Loading' : '';
  }

  function show(doc, main, url, how, hash) {
    page.abort();
    document.title = doc.title;
    document.querySelector('header.topbar').replaceWith(document.adoptNode(doc.querySelector('header.topbar')));
    document.querySelector('footer.foot').replaceWith(document.adoptNode(doc.querySelector('footer.foot')));
    document.querySelector('main').replaceWith(document.adoptNode(main));
    document.body.classList.remove('nav-open');

    shown = address(url);
    if (how.push && shown !== address(location)) history.pushState({}, '', shown + hash);
    else if (how.push || shown !== address(location)) history.replaceState({}, '', shown + hash);

    main.querySelectorAll('script:not([type])').forEach(function (old) {
      var s = document.createElement('script');
      s.textContent = old.textContent;
      old.replaceWith(s);
    });
    begin();

    var target = hash && document.getElementById(decodeURIComponent(hash.slice(1)));
    if (target) target.scrollIntoView();
    else if (!how.quiet) window.scrollTo(0, how.y || 0);
  }

  function explain(text) {
    var main = document.querySelector('main'), box = document.createElement('div');
    main.querySelectorAll('.flash').forEach(function (f) { f.remove(); });
    box.className = 'flash error';
    box.setAttribute('role', 'alert');
    box.textContent = text;
    main.prepend(box);
    window.scrollTo(0, 0);
  }

  async function open(href, how) {
    if (posting) return;
    var url = new URL(href, location.href), hash = url.hash;
    if (request) request.abort();
    var mine = request = new AbortController(), started = Date.now();
    posting = !!how.body;
    if (how.push) history.replaceState({ y: window.scrollY }, '');
    if (!how.quiet) ring(true);
    try {
      var r = await fetch(url.href.split('#')[0], { method: how.body ? 'POST' : 'GET', body: how.body, signal: mine.signal, cache: 'no-store' });
      var text = await r.text(), end = new URL(r.url);
      var doc = new DOMParser().parseFromString(text, 'text/html'), main = doc.querySelector('main');
      var usable = main && doc.querySelector('header.topbar') && doc.querySelector('footer.foot');
      if (!usable || styles(doc) !== styles(document)) {
        if (!how.body) { location.href = url.href; return; }
        if (usable || r.redirected) { location.href = end.href; return; }
        posting = false;
        ring(false);
        explain(text.length < 300 && !/</.test(text) ? text : 'Something went wrong. Please try again.');
        return;
      }
      if (!how.quiet && !still.matches) await wait(Math.max(0, SHOW_FOR - (Date.now() - started)));
      if (mine !== request) return;
      posting = false;
      show(doc, main, end, how, r.redirected ? '' : hash);
      ring(false);
      if (!how.quiet) {
        main.tabIndex = -1;
        main.focus({ preventScroll: true });
      }
    } catch (err) {
      if (mine !== request) return;
      var sent = posting;
      posting = false;
      if (how.quiet) return;
      if (!sent) { location.href = url.href; return; }
      ring(false);
      explain('The connection was lost. Your request may still have gone through, so check your orders or balance before trying again.');
    } finally {
      if (mine === request) request = null;
    }
  }
  window.openPage = function (href) { open(href, { push: true }); };
  window.refreshPage = function () { if (!request) open(location.href, { quiet: true }); };

  function ours(url) {
    return url.origin === location.origin && /(\.php|\/)$/.test(url.pathname);
  }

  document.addEventListener('click', function (e) {
    var a = e.target.closest('a[href]');
    if (!a || e.defaultPrevented || e.button || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey || a.target || a.hasAttribute('download')) return;
    var url = new URL(a.href);
    if (!ours(url)) return;
    if (/\/google-login\.php$/.test(url.pathname)) { ring(true); setTimeout(ring, 15000, false); return; }
    if (url.hash && address(url) === shown) return;
    e.preventDefault();
    open(url.href, { push: true });
  });

  document.addEventListener('submit', function (e) {
    var form = e.target, button = e.submitter;
    if (e.defaultPrevented || form.target) return;
    var url = new URL(form.getAttribute('action') || location.href, location.href);
    if (!ours(url)) return;
    e.preventDefault();
    var data = new URLSearchParams(new FormData(form));
    if (button && button.name) data.append(button.name, button.value);
    url.hash = '';
    if (form.method === 'post') open(url.href, { push: true, body: data });
    else { url.search = data.toString(); open(url.href, { push: true }); }
  });

  history.scrollRestoration = 'manual';
  window.addEventListener('popstate', function (e) {
    var y = e.state && e.state.y;
    if (address(location) !== shown) { open(location.href, { y: y }); return; }
    var target = location.hash && document.getElementById(location.hash.slice(1));
    if (y === undefined && target) target.scrollIntoView(); else window.scrollTo(0, y || 0);
  });
  window.addEventListener('pageshow', function (e) { if (e.persisted) ring(false); });
  window.addEventListener('beforeunload', function () { history.replaceState({ y: window.scrollY }, ''); });

  begin();
  if (history.state && history.state.y) window.scrollTo(0, history.state.y);
})();
