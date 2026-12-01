// tombol untuk konfirmasi sebelum dijalankan.
document.addEventListener('click', function (e) {
  var el = e.target.closest('[data-confirm]');
  if (el && !window.confirm(el.getAttribute('data-confirm'))) e.preventDefault();
});

// Kecilkan atau perbesar sidebar,
(function () {
  var root = document.documentElement;
  var btn = document.getElementById('side-toggle');
  if (!btn) return;
  var label = btn.querySelector('.label');
  function sync() {
    var c = root.classList.contains('side-collapsed');
    var text = c ? 'Perbesar menu' : 'Kecilkan menu';
    btn.setAttribute('aria-expanded', String(!c));
    btn.setAttribute('aria-label', text);
    if (label) label.textContent = text;
  }
  sync();
  btn.addEventListener('click', function () {
    root.classList.toggle('side-collapsed');
    try { localStorage.setItem('side', root.classList.contains('side-collapsed') ? 'collapsed' : 'open'); } catch (e) {}
    sync();
  });
})();

document.addEventListener('click', function (e) {
  var b = e.target.closest('.seg button[data-panel]');
  if (!b) return;
  var seg = b.closest('.seg');
  var group = seg.getAttribute('data-group');
  seg.querySelectorAll('button').forEach(function (x) { x.setAttribute('aria-pressed', x === b ? 'true' : 'false'); });
  document.querySelectorAll('[data-group-panel="' + group + '"]').forEach(function (p) { p.hidden = p.id !== b.getAttribute('data-panel'); });
  document.dispatchEvent(new CustomEvent('seg-change', { detail: { group: group, value: b.getAttribute('data-panel') } }));
});
