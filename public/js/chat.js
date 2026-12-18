/* Asistentul de chat: trimite întrebarea la server și afișează răspunsul. Cheia AI nu ajunge în browser. */
(function () {
  var root = document.querySelector('[data-chat]');
  if (!root) return;
  var panel = root.querySelector('.chat-p'), openBtn = root.querySelector('[data-chat-open]');
  var log = root.querySelector('[data-chat-log]'), form = root.querySelector('[data-chat-form]');
  var input = form.querySelector('textarea'), send = form.querySelector('button'), hints = root.querySelector('[data-chat-hints]');
  var first = log.innerHTML, busy = false, KEY = 'argento-chat';

  function save() { try { sessionStorage.setItem(KEY, log.innerHTML); } catch (e) {} }
  try { var old = sessionStorage.getItem(KEY); if (old) { log.innerHTML = old; hints.hidden = true; } } catch (e) {}

  function open(on) {
    panel.hidden = !on; root.classList.toggle('is-open', on); openBtn.setAttribute('aria-expanded', on ? 'true' : 'false');
    if (on) { log.scrollTop = log.scrollHeight; input.focus(); } else { openBtn.focus(); }
  }
  openBtn.addEventListener('click', function () { open(true); });
  root.querySelector('[data-chat-close]').addEventListener('click', function () { open(false); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !panel.hidden) open(false); });

  // Răspunsul este afișat ca text; devin legături doar adresele interne scrise ca [text](/cale/).
  function fill(el, text) {
    el.textContent = '';
    var re = /\[([^\]\n]{1,160})\]\((\/[^\s)]{0,300})\)|\*\*([^*\n]{1,200})\*\*/g, last = 0, m;
    while ((m = re.exec(text))) {
      if (m.index > last) el.appendChild(document.createTextNode(text.slice(last, m.index)));
      if (m[2]) { var a = document.createElement('a'); a.href = m[2]; a.textContent = m[1]; el.appendChild(a); }
      else { var b = document.createElement('strong'); b.textContent = m[3]; el.appendChild(b); }
      last = re.lastIndex;
    }
    if (last < text.length) el.appendChild(document.createTextNode(text.slice(last)));
  }
  function bubble(cls, text) {
    var d = document.createElement('div'); d.className = cls; fill(d, text); log.appendChild(d); log.scrollTop = log.scrollHeight; return d;
  }

  function ask(text) {
    text = text.trim();
    if (!text || busy) return;
    busy = true; send.disabled = true; hints.hidden = true;
    bubble('chat-u', text); input.value = ''; input.style.height = '';
    var wait = bubble('chat-a is-wait', 'Caut');
    fetch(root.dataset.url, { method: 'POST', credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': root.dataset.csrf },
      body: JSON.stringify({ mesaj: text }) })
      .then(function (r) {
        if (r.status === 429) return { raspuns: 'Ați trimis multe mesaje într-un timp scurt. Încercați din nou peste un minut.' };
        if (r.status === 419) return { raspuns: 'Sesiunea a expirat. Reîncărcați pagina și încercați din nou.' };
        if (!r.ok) throw new Error(r.status);
        return r.json();
      })
      .then(function (d) { wait.classList.remove('is-wait'); fill(wait, d.raspuns || 'Nu am primit un răspuns.'); })
      .catch(function () { wait.classList.remove('is-wait'); fill(wait, 'Nu am putut trimite mesajul. Verificați conexiunea și încercați din nou.'); })
      .then(function () { busy = false; send.disabled = false; log.scrollTop = log.scrollHeight; save(); input.focus(); });
  }

  form.addEventListener('submit', function (e) { e.preventDefault(); ask(input.value); });
  input.addEventListener('keydown', function (e) { if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); ask(input.value); } });
  input.addEventListener('input', function () { input.style.height = 'auto'; input.style.height = Math.min(input.scrollHeight, 120) + 'px'; });
  hints.addEventListener('click', function (e) { if (e.target.tagName === 'BUTTON') ask(e.target.textContent); });
  root.querySelector('[data-chat-new]').addEventListener('click', function () {
    if (busy) return;
    fetch(root.dataset.reset, { method: 'POST', credentials: 'same-origin', headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': root.dataset.csrf } });
    log.innerHTML = first; hints.hidden = false; try { sessionStorage.removeItem(KEY); } catch (e) {}
    input.focus();
  });
})();
