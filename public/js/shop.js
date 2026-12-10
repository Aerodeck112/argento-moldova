// Îmbunătățiri progresive; magazinul funcționează și fără JavaScript.
document.addEventListener('click', function (e) {
  var b = e.target.closest('[data-step]');
  if (!b) return;
  var input = b.parentNode.querySelector('input[type=number]');
  var step = parseInt(input.step || '1', 10), min = parseInt(input.dataset.min || input.min || '0', 10);
  var v = parseInt(input.value || '0', 10) + step * parseInt(b.dataset.step, 10);
  if (v < min) v = b.dataset.step === '1' ? min : (input.min === '0' ? 0 : min);
  input.value = v; input.dispatchEvent(new Event('input', {bubbles: true}));
});
// total selectat în tabelul de variante
(function () {
  var form = document.querySelector('[data-variants]'); if (!form) return;
  var out = form.querySelector('[data-selected]');
  function fmt(n){return (n/100).toLocaleString('ro-RO',{minimumFractionDigits:2,maximumFractionDigits:2})+' MDL';}
  form.addEventListener('input', function () {
    var total = 0, n = 0;
    form.querySelectorAll('input[data-price]').forEach(function (i) { var q = parseInt(i.value || '0', 10); if (q > 0) { total += q * parseInt(i.dataset.price, 10); n++; } });
    out.textContent = n ? n + (n === 1 ? ' variantă' : ' variante') + ' · ' + fmt(total) : 'Introduceți cantitatea la variantele dorite';
  });
})();
// galerie
document.addEventListener('click', function (e) {
  var a = e.target.closest('.gal .thumbs a'); if (!a) return;
  e.preventDefault(); var m = document.querySelector('.gal .main img'); m.src = a.href; m.removeAttribute('srcset');
});
// finalizare: recalcul la schimbarea livrării / localității + protecție la dublu clic
(function () {
  var form = document.querySelector('[data-checkout]'); if (!form) return;
  var box = document.querySelector('[data-summary]'), t;
  function toggle(){ var pick = form.querySelector('[name=delivery_method]:checked').value === 'pickup'; form.querySelectorAll('[data-delivery-only]').forEach(function (el) { el.hidden = pick; }); }
  function recalc() {
    toggle();
    var fd = new FormData(form);
    fetch(form.dataset.quote, {method: 'POST', body: fd, headers: {'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json'}})
      .then(function (r) { return r.json(); }).then(function (j) { box.innerHTML = j.html; }).catch(function () {});
  }
  form.addEventListener('change', function (e) { if (['delivery_method', 'district', 'locality_name'].indexOf(e.target.name) > -1) recalc(); });
  form.addEventListener('input', function (e) { if (e.target.name === 'locality_name') { clearTimeout(t); t = setTimeout(recalc, 500); } });
  form.addEventListener('submit', function () { var b = form.querySelector('[type=submit]'); setTimeout(function () { b.disabled = true; b.textContent = 'Se trimite…'; }, 0); });
  // localități filtrate după raion
  var d = form.querySelector('[name=district]'), list = document.getElementById('localitati');
  if (d && list) { var all = Array.prototype.slice.call(list.options).map(function (o) { return [o.dataset.d, o.value]; });
    var fill = function () { list.innerHTML = ''; all.forEach(function (x) { if (x[0] === d.value) { var o = document.createElement('option'); o.value = x[1]; list.appendChild(o); } }); };
    d.addEventListener('change', fill); fill(); }
  toggle();
})();

// meniul „Toate produsele”
(function () {
  var btn = document.querySelector('[data-mega-open]'), mega = document.getElementById('mega'); if (!btn || !mega) return;
  var shade = null, wide = window.matchMedia('(min-width: 860px)'), back = document.createElement('button');
  back.type = 'button'; back.className = 'mega-back'; back.textContent = '‹ Toate categoriile'; mega.querySelector('.mega-r').prepend(back);
  function place() { if (wide.matches) { var n = document.querySelector('.nav'); mega.style.top = (n.getBoundingClientRect().bottom + window.scrollY) + 'px'; } else mega.style.top = ''; }
  function open() { place(); mega.hidden = false; btn.setAttribute('aria-expanded', 'true'); mega.classList.remove('is-sub');
    if (wide.matches) { shade = document.createElement('div'); shade.className = 'mega-shade'; shade.addEventListener('click', close); document.body.appendChild(shade); } else document.body.style.overflow = 'hidden';
    var f = mega.querySelector('.mega-l a'); if (f) f.focus({preventScroll: true}); }
  function close() { mega.hidden = true; btn.setAttribute('aria-expanded', 'false'); if (shade) { shade.remove(); shade = null; } document.body.style.overflow = ''; }
  function tab(a) { mega.querySelectorAll('[data-mega-tab]').forEach(function (x) { x.classList.toggle('is-on', x === a); });
    mega.querySelectorAll('[data-mega-panel]').forEach(function (p) { p.classList.toggle('is-on', p.dataset.megaPanel === a.dataset.megaTab); }); }
  btn.addEventListener('click', function (e) { e.preventDefault(); mega.hidden ? open() : close(); });
  mega.addEventListener('mouseover', function (e) { var a = e.target.closest('[data-mega-tab]'); if (a && wide.matches) tab(a); });
  mega.addEventListener('focusin', function (e) { var a = e.target.closest('[data-mega-tab]'); if (a && wide.matches) tab(a); });
  mega.addEventListener('click', function (e) {
    if (e.target.closest('[data-mega-close]')) return close();
    if (e.target === back) { mega.classList.remove('is-sub'); return; }
    var a = e.target.closest('[data-mega-tab]');
    // pe telefon, primul clic deschide subcategoriile; categoriile fără subcategorii merg direct la pagină
    if (a && !wide.matches && mega.querySelector('[data-mega-panel="' + a.dataset.megaTab + '"] .mega-g a')) { e.preventDefault(); tab(a); mega.classList.add('is-sub'); mega.scrollTop = 0; }
  });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !mega.hidden) { close(); btn.focus(); } });
})();
// sugestii la căutare
(function () {
  var form = document.querySelector('[data-suggest]'); if (!form) return;
  var input = form.querySelector('input[type=search]'), box = form.querySelector('.sug'), t, seq = 0, act = -1;
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]; }); }
  function money(m) { return (m / 100).toLocaleString('ro-RO', {minimumFractionDigits: 2, maximumFractionDigits: 2}) + ' MDL'; }
  function hide() { box.hidden = true; input.setAttribute('aria-expanded', 'false'); act = -1; }
  function show(j, q) {
    var h = '';
    if (j.categories.length) h += '<h3>Categorii</h3>' + j.categories.map(function (c) { return '<a class="cat" role="option" href="' + esc(c.url) + '">' + esc(c.name) + '</a>'; }).join('');
    if (j.products.length) h += '<h3>Produse</h3>' + j.products.map(function (p) {
      return '<a role="option" href="' + esc(p.url) + '">' + (p.img ? '<img src="' + esc(p.img) + '" alt="" width="44" height="44">' : '<span class="noimg"></span>') + '<span>' + esc(p.name) + '</span>' +
        (p.price ? '<span class="pr">' + (p.from ? '<small>de la</small> ' : '') + money(p.price) + '</span>' : '<span></span>') + '</a>'; }).join('');
    if (!h) h = '<p class="none">Nimic găsit pentru „' + esc(q) + '”. Încearcă un cod de articol sau o dimensiune, de exemplu 6x80.</p>';
    else if (j.total > j.products.length) h += '<a class="all" href="' + esc(form.action) + '?q=' + encodeURIComponent(q) + '">Vezi toate cele ' + j.total + ' rezultate</a>';
    box.innerHTML = h; box.hidden = false; input.setAttribute('aria-expanded', 'true'); act = -1;
  }
  input.addEventListener('input', function () {
    clearTimeout(t); var q = input.value.trim(); if (q.length < 2) return hide();
    t = setTimeout(function () { var n = ++seq;
      fetch(form.dataset.suggest + '?q=' + encodeURIComponent(q), {headers: {Accept: 'application/json'}}).then(function (r) { return r.ok ? r.json() : null; })
        .then(function (j) { if (j && n === seq && input.value.trim() === q) show(j, q); }).catch(function () {}); }, 180);
  });
  input.addEventListener('keydown', function (e) {
    var items = box.hidden ? [] : [].slice.call(box.querySelectorAll('a'));
    if (e.key === 'Escape') return hide();
    if (!items.length || (e.key !== 'ArrowDown' && e.key !== 'ArrowUp' && e.key !== 'Enter')) return;
    if (e.key === 'Enter') { if (act > -1) { e.preventDefault(); location.href = items[act].href; } return; }
    e.preventDefault(); act = (act + (e.key === 'ArrowDown' ? 1 : -1) + items.length + (act < 0 && e.key === 'ArrowUp' ? 1 : 0)) % items.length;
    items.forEach(function (a, i) { a.classList.toggle('is-act', i === act); }); items[act].scrollIntoView({block: 'nearest'});
  });
  input.addEventListener('focus', function () { if (box.innerHTML && input.value.trim().length > 1) { box.hidden = false; input.setAttribute('aria-expanded', 'true'); } });
  document.addEventListener('click', function (e) { if (!form.contains(e.target)) hide(); });
})();
// șiruri de produse: săgețile derulează câte un ecran
document.querySelectorAll('[data-rail]').forEach(function (rail) {
  var track = rail.querySelector('.rail-t'), btns = rail.querySelectorAll('[data-rail-dir]');
  function sync() { btns[0].disabled = track.scrollLeft < 4; btns[1].disabled = track.scrollLeft + track.clientWidth > track.scrollWidth - 4; }
  btns.forEach(function (b) { b.addEventListener('click', function () { track.scrollBy({left: parseInt(b.dataset.railDir, 10) * track.clientWidth, behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth'}); }); });
  track.addEventListener('scroll', sync, {passive: true}); sync();
});
