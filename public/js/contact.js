/* Contact rapid: lista de canale și cererea scurtă de ofertă. Fără JavaScript, „Solicită o ofertă” rămâne disponibil ca pagină. */
(function () {
  var root = document.querySelector('[data-qc]');
  if (!root) return;
  var panel = root.querySelector('.qc-p'), openBtn = root.querySelector('[data-qc-open]');
  var list = root.querySelector('[data-qc-list]'), form = root.querySelector('[data-qc-form]'), ok = root.querySelector('[data-qc-ok]');
  var back = root.querySelector('[data-qc-back]'), title = root.querySelector('[data-qc-title]'), err = root.querySelector('[data-qc-err]');

  function view(name) {
    list.hidden = name !== 'list'; form.hidden = name !== 'form'; ok.hidden = name !== 'ok';
    back.hidden = name === 'list'; title.textContent = name === 'list' ? 'Contact rapid' : 'Solicită o ofertă';
    if (name === 'form') form.querySelector('textarea').focus();
  }
  function open(on) {
    panel.hidden = !on; root.classList.toggle('is-open', on); openBtn.setAttribute('aria-expanded', on ? 'true' : 'false');
    if (on) { view('list'); list.querySelector('.qc-i').focus(); } else { openBtn.focus(); }
  }
  openBtn.addEventListener('click', function () { open(true); });
  root.querySelector('[data-qc-close]').addEventListener('click', function () { open(false); });
  back.addEventListener('click', function () { view('list'); });
  root.querySelector('[data-qc-offer]').addEventListener('click', function () { view('form'); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !panel.hidden) open(false); });
  document.addEventListener('click', function (e) {
    var t = e.target.closest('[data-offer-open]');
    if (t) { e.preventDefault(); open(true); view('form'); return; }
    if (!panel.hidden && !root.contains(e.target)) { panel.hidden = true; root.classList.remove('is-open'); openBtn.setAttribute('aria-expanded', 'false'); }
  });
  var chatBtn = root.querySelector('[data-qc-chat]');
  if (chatBtn) chatBtn.addEventListener('click', function () {
    var c = document.querySelector('[data-chat-open]');
    panel.hidden = true; root.classList.remove('is-open'); openBtn.setAttribute('aria-expanded', 'false');
    if (c) c.click();
  });

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    var btn = form.querySelector('button[type=submit]');
    err.hidden = true; btn.disabled = true;
    fetch(form.action, { method: 'POST', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, body: new FormData(form), credentials: 'same-origin' })
      .then(function (r) { return r.json().then(function (j) { return { s: r.status, j: j }; }); })
      .then(function (x) {
        btn.disabled = false;
        if (x.s === 200 && x.j.ok) { root.querySelector('[data-qc-ref]').textContent = x.j.reference || ''; form.reset(); view('ok'); return; }
        var msg = 'Cererea nu a putut fi trimisă. Încercați din nou sau sunați-ne.';
        if (x.s === 422 && x.j.errors) { var k = Object.keys(x.j.errors)[0]; msg = x.j.errors[k][0]; var f = form.querySelector('[name="' + k + '"]'); if (f) f.focus(); }
        if (x.s === 429) msg = 'Prea multe cereri într-un timp scurt. Încercați peste un minut sau sunați-ne.';
        if (x.s === 419) msg = 'Pagina a expirat. Reîncărcați-o și trimiteți din nou.';
        err.textContent = msg; err.hidden = false;
      })
      .catch(function () { btn.disabled = false; err.textContent = 'Nu am putut trimite cererea. Verificați conexiunea și încercați din nou.'; err.hidden = false; });
  });
})();
