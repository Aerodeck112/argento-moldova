/* Argento agent: (1) coordonate GPS numai la apăsarea butonului; (2) coadă locală pentru formularele trimise fără semnal. */
(function () {
  'use strict';
  var KEY = 'argento_agent_queue_v1';
  var $ = function (id) { return document.getElementById(id); };
  function uuid() {
    if (window.crypto && crypto.randomUUID) { return crypto.randomUUID(); }
    return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function (c) { var r = Math.random() * 16 | 0; return (c === 'x' ? r : (r & 3 | 8)).toString(16); });
  }
  function load() { try { return JSON.parse(localStorage.getItem(KEY)) || []; } catch (e) { return []; } }
  function save(q) { try { localStorage.setItem(KEY, JSON.stringify(q)); } catch (e) { /* stocare plină */ } }
  function token() { var m = document.querySelector('meta[name=csrf-token]'); return m ? m.content : ''; }

  function render() {
    var q = load(), box = $('queue');
    if (!box) { return; }
    box.hidden = q.length === 0;
    $('offline').hidden = navigator.onLine;
    if (!q.length) { return; }
    $('queue-text').textContent = q.length + (q.length === 1 ? ' înregistrare netrimisă.' : ' înregistrări netrimise.');
    var ul = $('queue-list'); ul.innerHTML = '';
    q.forEach(function (it, i) {
      var li = document.createElement('li');
      li.textContent = it.label + (it.error ? ' — ' + it.error : '');
      if (it.error) {
        var b = document.createElement('button'); b.type = 'button'; b.className = 'link'; b.textContent = 'Șterge';
        b.onclick = function () { if (confirm('Ștergeți definitiv această înregistrare netrimisă?')) { var c = load(); c.splice(i, 1); save(c); render(); } };
        li.appendChild(document.createTextNode(' ')); li.appendChild(b);
      }
      ul.appendChild(li);
    });
  }

  function post(it) {
    var body = new URLSearchParams();
    it.fields.forEach(function (p) { if (p[0] !== '_token') { body.append(p[0], p[1]); } });
    return fetch(it.action, { method: 'POST', credentials: 'same-origin', headers: { 'X-CSRF-TOKEN': token(), 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, body: body });
  }

  var sending = false;
  function flush() {
    if (sending || !navigator.onLine) { return; }
    var q = load(); if (!q.length) { return; }
    sending = true;
    var i = 0;
    (function next() {
      var cur = load();
      if (i >= cur.length) { sending = false; render(); return; }
      var it = cur[i];
      if (it.error && it.final) { i++; next(); return; }
      post(it).then(function (r) {
        return r.json().catch(function () { return {}; }).then(function (j) {
          var c = load();
          if (r.ok && j.ok) { c.splice(i, 1); }                                   // trimis (sau era deja pe server): iese din coadă
          else if (r.status === 419 || r.status === 401) { c[i].error = 'Sesiune expirată: autentificați-vă din nou, apoi apăsați „Trimite acum”.'; i++; }
          else { c[i].error = (j.message || 'Serverul a refuzat înregistrarea (' + r.status + ').'); c[i].final = r.status === 422 || r.status === 409 || r.status === 403; i++; }
          save(c); next();
        });
      }).catch(function () { sending = false; render(); });                       // tot fără semnal: rămâne în coadă
    })();
  }

  document.addEventListener('submit', function (e) {
    var f = e.target;
    if (!f.matches || !f.matches('form[data-offline]')) { return; }
    if (f.dataset.sending) { return; }
    var hasFiles = Array.prototype.some.call(f.querySelectorAll('input[type=file]'), function (i) { return i.files && i.files.length; });
    if (navigator.onLine && hasFiles) { return; }                                  // cu poze și cu semnal: trimitere obișnuită
    e.preventDefault();
    var fields = [];
    new FormData(f).forEach(function (v, k) { if (typeof v === 'string') { fields.push([k, v]); } });
    var it = { action: f.action, fields: fields, label: f.dataset.offline + ' · ' + new Date().toLocaleString('ro-RO'), at: Date.now() };
    f.dataset.sending = '1';
    var done = function (queued) {
      delete f.dataset.sending;
      if (queued) {
        var q = load(); q.push(it); save(q); render();
        alert('Fără semnal: am salvat pe telefon. Se trimite automat când revine conexiunea.' + (hasFiles ? ' Pozele NU se păstrează offline: adăugați-le după trimitere.' : ''));
        var id = f.querySelector('input[name=client_uuid],input[name=idempotency_key]'); if (id) { id.value = uuid(); }
        f.reset();
      }
    };
    if (!navigator.onLine) { done(true); return; }
    post(it).then(function (r) {
      if (r.redirected || r.ok) { return r.json().catch(function () { return {}; }).then(function (j) { delete f.dataset.sending; location.href = j.url || r.url; }); }
      delete f.dataset.sending; f.dataset.sending = '1'; f.submit();               // eroare de validare: trimitere clasică, ca să apară mesajele
    }).catch(function () { done(true); });
  });

  // GPS: o singură citire, la apăsarea butonului „Înregistrează vizita / Ia coordonatele”.
  document.addEventListener('click', function (e) {
    var b = e.target.closest ? e.target.closest('[data-geo]') : null;
    if (!b) { return; }
    var box = $('geo'), msg = $('geo-msg'), fb = $('geo-fallback');
    var set = function (n, v) { var el = document.querySelector('input[name=' + n + ']'); if (el) { el.value = v; } };
    set('visited_at', new Date().toISOString());
    var fail = function (reason, text) {
      msg.textContent = text; fb.hidden = false;
      var sel = document.querySelector('select[name=geo_reason]'); if (sel) { sel.value = reason; }
    };
    if (!navigator.geolocation) { fail('unsupported', 'Telefonul nu oferă coordonate. Completați locația declarată.'); return; }
    msg.textContent = 'Se citesc coordonatele…';
    navigator.geolocation.getCurrentPosition(function (p) {
      set('lat', p.coords.latitude.toFixed(7)); set('lng', p.coords.longitude.toFixed(7)); set('accuracy_m', Math.round(p.coords.accuracy));
      box.classList.add('ok'); fb.hidden = true;
      msg.textContent = 'Coordonate salvate: ' + p.coords.latitude.toFixed(5) + ', ' + p.coords.longitude.toFixed(5) + ' (precizie ±' + Math.round(p.coords.accuracy) + ' m), ora ' + new Date().toLocaleTimeString('ro-RO') + '.';
      if (p.coords.accuracy > 500) { msg.textContent += ' Precizie slabă: puteți adăuga și locația declarată.'; fb.hidden = false; }
    }, function (err) {
      fail(err.code === 1 ? 'denied' : 'weak', err.code === 1 ? 'Accesul la locație a fost refuzat. Completați locația declarată și motivul.' : 'Semnal GPS slab. Completați locația declarată și motivul.');
    }, { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 });
  });

  window.addEventListener('online', function () { render(); flush(); });
  window.addEventListener('offline', render);
  document.addEventListener('DOMContentLoaded', function () {
    render(); flush();
    var s = $('queue-send'); if (s) { s.onclick = function () { var q = load(); q.forEach(function (x) { if (!x.final) { delete x.error; } }); save(q); flush(); }; }
  });
})();
