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
