(function () {
  'use strict';
  var sky = document.querySelector('.sky');
  var canvas = sky && sky.querySelector('canvas');
  var ctx = canvas && canvas.getContext('2d');
  if (!ctx) return;

  var still = window.matchMedia('(prefers-reduced-motion: reduce)');
  var COLORS = ['226,236,255', '190,215,255', '255,255,255', '255,232,210', '160,220,235'];
  var stars = [], width = 0, height = 0, scale = 1, last = 0, timer = 0;

  sky.style.setProperty('--since', '-' + (Date.now() / 1000 % 7200).toFixed(2) + 's');

  var seed = 1;
  function random() {
    seed = seed + 0x6D2B79F5 | 0;
    var t = Math.imul(seed ^ seed >>> 15, 1 | seed);
    t = t + Math.imul(t ^ t >>> 7, 61 | t) ^ t;
    return ((t ^ t >>> 14) >>> 0) / 4294967296;
  }

  var dots = COLORS.map(function (c) {
    var d = document.createElement('canvas'), x = d.getContext('2d');
    d.width = d.height = 32;
    var g = x.createRadialGradient(16, 16, 0, 16, 16, 16);
    g.addColorStop(0, 'rgba(' + c + ',1)');
    g.addColorStop(0.22, 'rgba(' + c + ',.95)');
    g.addColorStop(0.42, 'rgba(' + c + ',.28)');
    g.addColorStop(0.7, 'rgba(' + c + ',.06)');
    g.addColorStop(1, 'rgba(' + c + ',0)');
    x.fillStyle = g;
    x.fillRect(0, 0, 32, 32);
    return d;
  });

  function setup() {
    var w = sky.clientWidth, h = sky.clientHeight;
    if (w === width && Math.abs(h - height) < 120) return;
    width = w; height = h;
    scale = Math.min(window.devicePixelRatio || 1, 1.5);
    canvas.width = Math.round(w * scale);
    canvas.height = Math.round(h * scale);
    seed = 20417;
    stars = [];
    var count = Math.min(1100, Math.round(w * h / 1700));
    var groups = [];
    for (var g = 0; g < 7; g++) groups.push([random(), random(), 0.05 + random() * 0.13]);
    for (var i = 0; i < count; i++) {
      var x = random(), y = random();
      if (random() < 0.34) {
        var near = groups[Math.floor(random() * groups.length)];
        var a = random() * 6.2832, d = near[2] * Math.sqrt(-2 * Math.log(1 - random() * 0.98));
        x = near[0] + Math.cos(a) * d;
        y = near[1] + Math.sin(a) * d * 1.4;
      }
      var m = Math.pow(random(), 7);
      stars.push({
        x: x - Math.floor(x), y: y - Math.floor(y),
        size: 2 + m * 7.5,
        light: 0.3 + random() * 0.4 + m * 0.5,
        dot: dots[random() < 0.5 ? 0 : Math.floor(random() * dots.length)],
        speed: 1.1 + random() * 1.6 + m * 5,
        flicker: random() < 0.45 ? 0.25 + random() * 0.55 : 0.06,
        rate: 0.5 + random() * 1.5, phase: random() * 6.2832
      });
    }
  }

  function draw(now) {
    ctx.setTransform(scale, 0, 0, scale, 0, 0);
    ctx.clearRect(0, 0, width, height);
    var w = width + 20, h = height + 20, edge = Math.max(0, width / 2 - 600) - 60;
    for (var i = 0; i < stars.length; i++) {
      var s = stars[i];
      var x = (s.x * w - now * s.speed) % w; if (x < 0) x += w;
      var y = (s.y * h + now * s.speed * 0.22) % h;
      var wave = (Math.sin(now * s.rate + s.phase) + Math.sin(now * s.rate * 1.73 + s.phase * 2.1)) / 4 + 0.5;
      var inside = Math.min(1, Math.max(0, (Math.min(x - 10, width + 10 - x) - edge) / 120));
      ctx.globalAlpha = Math.min(1, s.light * (1 - s.flicker * wave)) * (1 - 0.58 * inside);
      ctx.drawImage(s.dot, x - 10 - s.size / 2, y - 10 - s.size / 2, s.size, s.size);
    }
    ctx.globalAlpha = 1;
  }

  function clock() { return Date.now() / 1000 % 86400; }

  function frame(t) {
    timer = requestAnimationFrame(frame);
    if (t - last < 30 || document.body && document.body.classList.contains('loading')) return;
    last = t;
    draw(clock());
  }
  function start() {
    cancelAnimationFrame(timer);
    timer = 0;
    setup();
    draw(still.matches ? 0 : clock());
    if (!still.matches && !document.hidden) timer = requestAnimationFrame(frame);
  }
  document.addEventListener('visibilitychange', start);
  window.addEventListener('resize', start);
  if (still.addEventListener) still.addEventListener('change', start);
  start();
})();
