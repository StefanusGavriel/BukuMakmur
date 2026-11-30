// Grafik garis penjualan (SVG, tanpa library). Data dari <script type="application/json" id="data-grafik">.
(function () {
  var holder = document.getElementById('grafik');
  var raw = document.getElementById('data-grafik');
  if (!holder || !raw) return;
  var D = JSON.parse(raw.textContent);
  var metric = 'rupiah';
  var NS = 'http://www.w3.org/2000/svg';

  function rp(n) { return 'Rp ' + Math.round(n).toLocaleString('id-ID'); }
  function axis(n) {
    if (metric === 'nota') return String(n);
    if (n >= 1e6) return 'Rp ' + (Math.round(n / 1e5) / 10).toString().replace('.', ',') + ' jt';
    if (n >= 1e3) return 'Rp ' + Math.round(n / 1e3) + ' rb';
    return 'Rp ' + n;
  }
  function ymaxOf(max) {
    if (metric === 'nota') return Math.max(4, Math.ceil(max / 4) * 4);
    if (max <= 0) return 100000;
    var p = Math.pow(10, Math.floor(Math.log10(max))), f = max / p;
    return (f <= 1 ? 1 : f <= 2 ? 2 : f <= 4 ? 4 : f <= 8 ? 8 : 10) * p;
  }
  function el(name, attrs) {
    var e = document.createElementNS(NS, name);
    for (var k in attrs) e.setAttribute(k, attrs[k]);
    return e;
  }

  var tip = document.createElement('div');
  tip.className = 'tip';
  tip.hidden = true;

  function draw() {
    var vals = metric === 'nota' ? D.nota : D.rupiah;
    var n = vals.length;
    var w = Math.max(280, holder.clientWidth);
    var h = w < 520 ? 240 : 300;
    var m = { l: metric === 'nota' ? 36 : 74, r: 16, t: 14, b: 32 };
    var iw = w - m.l - m.r, ih = h - m.t - m.b;
    var ymax = ymaxOf(Math.max.apply(null, vals.concat([0])));
    function X(i) { return n === 1 ? m.l + iw / 2 : m.l + i * iw / (n - 1); }
    function Y(v) { return m.t + ih - (v / ymax) * ih; }

    var svg = el('svg', { viewBox: '0 0 ' + w + ' ' + h, width: w, height: h, role: 'img',
      'aria-label': 'Grafik penjualan ' + (metric === 'nota' ? 'jumlah nota' : 'dalam rupiah') + ' per ' + (D.perHari ? 'hari' : 'bulan') + '. Data lengkap ada di tabel di bawah grafik.' });

    for (var t = 0; t <= 4; t++) {
      var v = ymax * t / 4, y = Y(v);
      svg.appendChild(el('line', { x1: m.l, x2: w - m.r, y1: y, y2: y, 'class': 'g-grid' }));
      var tx = el('text', { x: m.l - 10, y: y + 4, 'text-anchor': 'end', 'class': 'g-txt' });
      tx.textContent = axis(v);
      svg.appendChild(tx);
    }
    var maxLabels = Math.max(2, Math.floor(iw / 72)), step = Math.ceil(n / maxLabels);
    for (var i = 0; i < n; i += step) {
      var lx = el('text', { x: X(i), y: h - 8, 'text-anchor': n === 1 ? 'middle' : (i === 0 ? 'start' : (i + step >= n ? 'end' : 'middle')), 'class': 'g-txt' });
      lx.textContent = D.short[i];
      svg.appendChild(lx);
    }
    if (n > 1) {
      var d = '';
      for (var j = 0; j < n; j++) d += (j ? 'L' : 'M') + X(j).toFixed(1) + ' ' + Y(vals[j]).toFixed(1);
      svg.appendChild(el('path', { d: d + 'L' + X(n - 1).toFixed(1) + ' ' + Y(0) + 'L' + X(0).toFixed(1) + ' ' + Y(0) + 'Z', 'class': 'g-area' }));
      svg.appendChild(el('path', { d: d, 'class': 'g-line' }));
    }
    if (n <= 31) for (var k = 0; k < n; k++) svg.appendChild(el('circle', { cx: X(k), cy: Y(vals[k]), r: 3.5, 'class': 'g-dot' }));

    var guide = el('line', { y1: m.t, y2: m.t + ih, 'class': 'g-guide', visibility: 'hidden' });
    var dot = el('circle', { r: 5.5, 'class': 'g-dot', visibility: 'hidden' });
    svg.appendChild(guide); svg.appendChild(dot);
    var over = el('rect', { x: m.l, y: m.t, width: iw, height: ih, fill: 'transparent' });
    svg.appendChild(over);

    over.addEventListener('pointermove', function (ev) {
      var box = svg.getBoundingClientRect();
      var px = (ev.clientX - box.left) * (w / box.width);
      var idx = n === 1 ? 0 : Math.max(0, Math.min(n - 1, Math.round((px - m.l) / iw * (n - 1))));
      var x = X(idx), y = Y(vals[idx]);
      guide.setAttribute('x1', x); guide.setAttribute('x2', x); guide.setAttribute('visibility', 'visible');
      dot.setAttribute('cx', x); dot.setAttribute('cy', y); dot.setAttribute('visibility', 'visible');
      tip.innerHTML = '';
      var b = document.createElement('b'); b.textContent = D.labels[idx];
      tip.appendChild(b);
      tip.appendChild(document.createTextNode(metric === 'nota' ? vals[idx] + ' nota' : rp(vals[idx])));
      tip.hidden = false;
      tip.style.left = (x * box.width / w) + 'px';
      tip.style.top = (y * box.height / h) + 'px';
    });
    over.addEventListener('pointerleave', function () {
      guide.setAttribute('visibility', 'hidden'); dot.setAttribute('visibility', 'hidden'); tip.hidden = true;
    });

    holder.innerHTML = '';
    holder.appendChild(svg);
    holder.appendChild(tip);
  }

  document.addEventListener('seg-change', function (e) {
    if (e.detail.group === 'metrik') { metric = e.detail.value; draw(); }
  });
  var timer;
  window.addEventListener('resize', function () { clearTimeout(timer); timer = setTimeout(draw, 120); });
  draw();
})();
