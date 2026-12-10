// Prima pagină: slider și configuratorul de dimensiuni. Fără biblioteci externe.
(function () {
  var calm = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  // ---------- slider ----------
  var sl = document.querySelector('[data-slider]');
  if (sl) (function () {
    var slides = [].slice.call(sl.querySelectorAll('.sl-s')), tabs = [].slice.call(sl.querySelectorAll('.sl-tab'));
    if (slides.length < 2) return;
    var stage = sl.querySelector('.sl-stage'), pauseBtn = sl.querySelector('[data-pause]'), cur = 0, userPaused = calm, hold = 0;
    function show(n) {
      n = (n + slides.length) % slides.length; if (n === cur) return;
      slides.forEach(function (s, i) {
        var on = i === n; s.classList.toggle('is-on', on);
        if (on) s.removeAttribute('aria-hidden'); else s.setAttribute('aria-hidden', 'true');
        var a = s.querySelector('a'); if (a) a.tabIndex = on ? 0 : -1;
      });
      tabs.forEach(function (t, i) { t.classList.toggle('is-on', i === n); if (i === n) t.setAttribute('aria-current', 'true'); else t.removeAttribute('aria-current'); });
      cur = n;
    }
    function sync() {
      if (userPaused) sl.removeAttribute('data-auto'); else sl.setAttribute('data-auto', '');
      sl.classList.toggle('is-paused', hold > 0 || document.hidden);
      if (pauseBtn) { pauseBtn.setAttribute('aria-pressed', userPaused ? 'true' : 'false'); pauseBtn.setAttribute('aria-label', userPaused ? 'Pornește derularea automată' : 'Oprește derularea automată'); }
    }
    // derularea automată este condusă de animația barei din eticheta activă
    sl.addEventListener('animationend', function (e) { if (e.animationName === 'sl-bar') show(cur + 1); });
    sl.addEventListener('click', function (e) {
      var t = e.target.closest('[data-go]'); if (t) return show(parseInt(t.dataset.go, 10));
      var a = e.target.closest('[data-dir]'); if (a) return show(cur + parseInt(a.dataset.dir, 10));
      if (e.target.closest('[data-pause]')) { userPaused = !userPaused; sync(); }
    });
    stage.addEventListener('mouseenter', function () { hold++; sync(); });
    stage.addEventListener('mouseleave', function () { hold = Math.max(0, hold - 1); sync(); });
    sl.addEventListener('focusin', function () { hold++; sync(); });
    sl.addEventListener('focusout', function () { hold = Math.max(0, hold - 1); sync(); });
    document.addEventListener('visibilitychange', sync);
    sl.addEventListener('keydown', function (e) { if (e.key === 'ArrowLeft') show(cur - 1); else if (e.key === 'ArrowRight') show(cur + 1); });
    var x0 = null, y0 = 0;
    stage.addEventListener('pointerdown', function (e) { if (e.pointerType === 'mouse' && e.button !== 0) return; x0 = e.clientX; y0 = e.clientY; });
    stage.addEventListener('pointerup', function (e) {
      if (x0 === null) return; var dx = e.clientX - x0, dy = e.clientY - y0; x0 = null;
      if (Math.abs(dx) > 45 && Math.abs(dx) > Math.abs(dy) * 1.5) show(cur + (dx < 0 ? 1 : -1));
    });
    stage.addEventListener('pointercancel', function () { x0 = null; });
    sync();
  })();

  // ---------- configurator ----------
  var cf = document.querySelector('[data-finder]');
  if (cf) (function () {
    var box = { groups: cf.querySelector('[data-groups]'), diams: cf.querySelector('[data-diams]'), range: cf.querySelector('[data-range]'),
      out: cf.querySelector('[data-len-out]'), min: cf.querySelector('[data-len-min]'), max: cf.querySelector('[data-len-max]'),
      svg: cf.querySelector('[data-svg]'), res: cf.querySelector('[data-results]') };
    var data, st = { g: -1, d: null, li: 0 }, lens = [], drawn = null, raf = 0;
    function num(n) { return String(n).replace('.', ','); }
    function money(m) { return (m / 100).toLocaleString('ro-RO', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' MDL'; }
    function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
    function pool() { return data.variants.filter(function (v) { return st.g < 0 || data.products[v[1]][3] === st.g; }); }
    function uniq(a) { return a.filter(function (x, i) { return a.indexOf(x) === i; }).sort(function (a, b) { return a - b; }); }

    function chips(el, items, active, attr) {
      el.innerHTML = items.map(function (it) {
        return '<button type="button" class="chip" ' + attr + '="' + it[0] + '" aria-pressed="' + (it[0] === active) + '">' + esc(it[1]) + '</button>';
      }).join('');
    }
    function refresh(keepLen) {
      var p = pool(), ds = uniq(p.map(function (v) { return v[2]; }));
      if (ds.indexOf(st.d) < 0) st.d = ds.indexOf(6) > -1 ? 6 : ds[Math.floor(ds.length / 2)];
      var want = keepLen && lens.length ? lens[st.li] : null;
      lens = uniq(p.filter(function (v) { return v[2] === st.d; }).map(function (v) { return v[3]; }));
      if (want !== null) { var best = 0; lens.forEach(function (l, i) { if (Math.abs(l - want) < Math.abs(lens[best] - want)) best = i; }); st.li = best; }
      else st.li = Math.min(lens.length - 1, Math.floor(lens.length / 2));
      var counts = {}; data.variants.forEach(function (v) { var g = data.products[v[1]][3]; counts[g] = (counts[g] || 0) + 1; });
      var gs = Object.keys(counts).map(Number).sort(function (a, b) { return counts[b] - counts[a]; }).map(function (g) { return [g, data.groups[g]]; });
      chips(box.groups, [[-1, 'Toate']].concat(gs), st.g, 'data-g');
      chips(box.diams, ds.map(function (d) { return [d, num(d)]; }), st.d, 'data-d');
      box.range.max = lens.length - 1; box.range.value = st.li; box.range.disabled = lens.length < 2;
      box.min.textContent = num(lens[0]) + ' mm'; box.max.textContent = num(lens[lens.length - 1]) + ' mm';
      render();
    }
    function render() {
      var L = lens[st.li];
      box.out.textContent = num(L);
      box.range.setAttribute('aria-valuetext', num(L) + ' mm');
      cf.querySelector('[data-len="-1"]').disabled = st.li <= 0; cf.querySelector('[data-len="1"]').disabled = st.li >= lens.length - 1;
      var hits = pool().filter(function (v) { return v[2] === st.d && v[3] === L; });
      var tally = {}, shape = 'rod', top = 0;
      hits.forEach(function (v) { var k = data.products[v[1]][4]; tally[k] = (tally[k] || 0) + 1; if (tally[k] > top) { top = tally[k]; shape = k; } });
      tween(shape, st.d, L, lens[lens.length - 1]);
      var shown = hits.slice(0, 6);
      box.res.innerHTML = '<p class="cf-count">' + (hits.length === 1 ? 'O variantă' : hits.length + ' variante') + ' la ' + num(st.d) + ' × ' + num(L) + ' mm</p>' +
        shown.map(function (v) {
          var p = data.products[v[1]];
          return '<div class="cf-row">' + (p[2] ? '<img src="' + esc(p[2]) + '" alt="" loading="lazy" width="56" height="56">' : '<span class="noimg"></span>') +
            '<div><a class="nm" href="' + esc(p[1]) + '">' + esc(p[0]) + '</a><span class="sk mono">' + esc(v[4]) + '</span></div>' +
            '<form method="post" action="' + esc(cf.dataset.cart) + '"><input type="hidden" name="_token" value="' + esc(cf.dataset.csrf) + '">' +
            '<span class="pr">' + money(v[5]) + ' <small>/ ' + esc(v[6]) + '</small></span>' +
            '<span class="cf-buy"><input type="number" name="items[' + v[0] + ']" value="' + v[7] + '" min="' + v[7] + '" aria-label="Cantitate, ' + esc(v[4]) + '">' +
            '<button class="btn btn-y btn-s" type="submit">Adaugă în coș</button></span></form></div>';
        }).join('') + (hits.length > shown.length ? '<p class="cf-more">Încă ' + (hits.length - shown.length) + ' în catalog: caută „' + num(st.d) + 'x' + num(L) + '”.</p>' : '');
    }

    // desenul: aceeași scară pentru toate lungimile diametrului ales; grosimea are un minim ca să rămână lizibilă
    function tween(shape, d, L, Lmax) {
      cancelAnimationFrame(raf);
      var to = { d: d, L: L, Lmax: Lmax }, from = drawn && !calm ? drawn : to, t0 = null;
      function step(ts) {
        if (t0 === null) t0 = ts; var k = Math.min(1, (ts - t0) / 260), e = 1 - Math.pow(1 - k, 3);
        var now = { d: from.d + (to.d - from.d) * e, L: from.L + (to.L - from.L) * e, Lmax: from.Lmax + (to.Lmax - from.Lmax) * e };
        draw(shape, now, to); drawn = now; if (k < 1) raf = requestAnimationFrame(step);
      }
      if (from === to) { draw(shape, to, to); drawn = to; } else raf = requestAnimationFrame(step);
    }
    function draw(shape, v, label) {
      var W = 800, cy = 104, x0 = 124, room = 630, s = room / v.Lmax, len = Math.max(40, v.L * s), h = Math.min(84, Math.max(26, v.d * Math.max(s, 4.2))), r = h / 2;
      var x1 = x0 + len, top = cy - r, bot = cy + r, o = '', i, hx = x0;
      o += '<line class="axis" x1="' + (x0 - 16) + '" y1="' + cy + '" x2="' + (W - 20) + '" y2="' + cy + '"/>';
      if (shape === 'screw') {
        var hw = Math.min(r * .9, len * .2), tip = Math.min(r * 2.2, len * .25), thr0 = x0 + hw + (len - hw - tip) * .32;
        o += '<path class="part" d="M' + x0 + ' ' + (cy - r * 1.9) + 'L' + (x0 + hw) + ' ' + top + 'L' + (x1 - tip) + ' ' + top + 'L' + x1 + ' ' + cy + 'L' + (x1 - tip) + ' ' + bot + 'L' + (x0 + hw) + ' ' + bot + 'L' + x0 + ' ' + (cy + r * 1.9) + 'Z"/>';
        var pitch = Math.max(7, r * .75), path = '';
        for (i = thr0; i < x1 - tip * .55; i += pitch) { var rr = i > x1 - tip ? r * (x1 - i) / tip : r; path += 'M' + i + ' ' + (cy - rr) + 'L' + (i + pitch * .55) + ' ' + (cy + rr); }
        o += '<path class="thr" d="' + path + '"/>';
      } else if (shape === 'bolt') {
        var hd = Math.min(r * 1.3, len * .22), hh = r * 1.75, t0 = x0 + hd + (len - hd) * .45; hx = x0;
        o += '<rect class="part" x="' + x0 + '" y="' + (cy - hh) + '" width="' + hd + '" height="' + hh * 2 + '"/><path class="thr" d="M' + x0 + ' ' + (cy - hh * .5) + 'h' + hd + 'M' + x0 + ' ' + (cy + hh * .5) + 'h' + hd + '"/>';
        o += '<path class="part" d="M' + (x0 + hd) + ' ' + top + 'L' + (x1 - 5) + ' ' + top + 'L' + x1 + ' ' + (top + 5) + 'L' + x1 + ' ' + (bot - 5) + 'L' + (x1 - 5) + ' ' + bot + 'L' + (x0 + hd) + ' ' + bot + 'Z"/>';
        var bp = '', pp = Math.max(5, r * .45); for (i = t0; i < x1 - 4; i += pp) bp += 'M' + i + ' ' + top + 'L' + (i + pp * .4) + ' ' + bot;
        o += '<path class="thr" d="' + bp + '"/>';
      } else if (shape === 'drill') {
        var sh = len * .28, tp = Math.min(r * 1.2, len * .1), f0 = x0 + sh;
        o += '<path class="part" d="M' + x0 + ' ' + top + 'L' + (x1 - tp) + ' ' + top + 'L' + x1 + ' ' + cy + 'L' + (x1 - tp) + ' ' + bot + 'L' + x0 + ' ' + bot + 'Z"/>';
        var dp = 'M' + f0 + ' ' + top + 'V' + bot, w = Math.max(14, r * 1.7);
        for (i = f0; i < x1 - tp - w * .3; i += w) dp += 'M' + i + ' ' + bot + 'C' + (i + w * .35) + ' ' + bot + ' ' + (i + w * .65) + ' ' + top + ' ' + Math.min(i + w, x1 - tp) + ' ' + top;
        o += '<path class="thr" d="' + dp + '"/>';
      } else {
        o += '<rect class="part" x="' + x0 + '" y="' + top + '" width="' + len + '" height="' + h + '" rx="3"/>';
      }
      // cote: lungimea dedesubt, diametrul în stânga
      var dy = Math.min(244, Math.max(bot, cy + r * 1.9) + 44), mid = (x0 + x1) / 2, lt = 'L ' + num(label.L) + ' mm', dt = (shape === 'rod' ? '' : 'Ø ') + num(label.d);
      o += '<path class="dim" d="M' + x0 + ' ' + (bot + 8) + 'V' + (dy + 8) + 'M' + x1 + ' ' + (cy + 8) + 'V' + (dy + 8) + 'M' + x0 + ' ' + dy + 'H' + x1 + 'M' + x0 + ' ' + dy + 'l10 -5v10zM' + x1 + ' ' + dy + 'l-10 -5v10z"/>';
      var lw = lt.length * 11 + 22; o += '<rect class="lab" x="' + (Math.max(x0, mid - lw / 2)) + '" y="' + (dy - 17) + '" width="' + lw + '" height="34" rx="2"/><text x="' + (Math.max(x0, mid - lw / 2) + lw / 2) + '" y="' + (dy + 8) + '" text-anchor="middle">' + lt + '</text>';
      o += '<path class="dim" d="M' + (x0 - 8) + ' ' + top + 'H88M' + (x0 - 8) + ' ' + bot + 'H88M96 ' + top + 'V' + bot + '"/><text x="80" y="' + (cy + 8) + '" text-anchor="end">' + dt + '</text>';
      box.svg.innerHTML = o;
    }

    cf.addEventListener('click', function (e) {
      var g = e.target.closest('[data-g]'), d = e.target.closest('[data-d]'), l = e.target.closest('[data-len]');
      if (g) { st.g = parseInt(g.dataset.g, 10); refresh(true); cf.querySelector('[data-g="' + st.g + '"]').focus(); }
      else if (d) { st.d = parseFloat(d.dataset.d); refresh(true); cf.querySelector('[data-d="' + st.d + '"]').focus(); }
      else if (l && !l.disabled) { st.li = Math.max(0, Math.min(lens.length - 1, st.li + parseInt(l.dataset.len, 10))); box.range.value = st.li; render(); }
    });
    box.range.addEventListener('input', function () { st.li = parseInt(box.range.value, 10); render(); });

    function load() {
      fetch(cf.dataset.src, { headers: { Accept: 'application/json' } }).then(function (r) { if (!r.ok) throw 0; return r.json(); })
        .then(function (j) { if (!j.variants || !j.variants.length) throw 0; data = j; refresh(false); })
        .catch(function () { box.res.innerHTML = '<p>Dimensiunile nu au putut fi încărcate. Reîncarcă pagina sau caută direct în catalog.</p>'; });
    }
    if ('IntersectionObserver' in window) { var io = new IntersectionObserver(function (en) { if (en[0].isIntersecting) { io.disconnect(); load(); } }, { rootMargin: '600px' }); io.observe(cf); } else load();
  })();
})();
