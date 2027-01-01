// Misura la lettura: tempo attivo per ogni parte e profondità di scroll. Niente cookie, niente memoria nel browser.
(function () {
  var url = document.currentScript.dataset.traccia, eventi = [];
  function ev(n) { if (eventi.indexOf(n) < 0) { eventi.push(n); invia(); } }
  document.querySelectorAll('[data-stampa]').forEach(function (b) { b.addEventListener('click', function () { ev('Ha salvato il PDF'); window.print(); }); });
  document.querySelectorAll('[data-evento]').forEach(function (a) { a.addEventListener('click', function () { ev(a.dataset.evento); }); });
  var f = document.querySelector('.accetta form');
  if (f) { f.addEventListener('input', function () { ev('Ha iniziato a compilare'); }); f.addEventListener('submit', function () { ev('Ha premuto Accetta'); }); }
  // barra in alto: nome della parte che si sta leggendo, avanzamento e indice
  var voci = Array.from(document.querySelectorAll('.guida a[href^="#"]')).filter(function (a) { return a.closest('ol'); }), nome = document.querySelector('[data-qui]'), menu = document.querySelector('.guida details');
  function qui() {
    var k = -1; voci.forEach(function (a, i) { var m = document.getElementById(a.hash.slice(1)); if (m && m.getBoundingClientRect().top < innerHeight * .4) k = i; });
    voci.forEach(function (a, i) { if (i === k) a.setAttribute('aria-current', 'true'); else a.removeAttribute('aria-current'); });
    nome.textContent = k < 0 ? 'Indice' : voci[k].textContent;
    var g = menu.parentNode.parentNode; g.classList.toggle('attaccata', g.getBoundingClientRect().top <= 0);
    g.style.setProperty('--letto', Math.min(1, scrollY / Math.max(1, document.documentElement.scrollHeight - innerHeight)));
  }
  if (nome) { addEventListener('scroll', qui, { passive: true }); qui(); document.addEventListener('click', function (e) { if (menu.open && (!menu.contains(e.target) || e.target.closest('a'))) menu.open = false; }); menu.addEventListener('keydown', function (e) { if (e.key === 'Escape') { menu.open = false; menu.firstElementChild.focus(); } }); }
  if (!url) { invia = function () {}; return; }

  var id = Array.from(crypto.getRandomValues(new Uint8Array(8)), function (b) { return b.toString(16).padStart(2, '0'); }).join('');
  var parti = Array.from(document.querySelectorAll('[data-parte]')), tempi = {}, attivo = 0, fondo = 0, mossa = Date.now(), prima = Date.now(), inviato = '';
  ['scroll', 'mousemove', 'touchstart', 'keydown', 'click'].forEach(function (e) { addEventListener(e, function () { mossa = Date.now(); }, { passive: true }); });

  function scorri() { var h = document.documentElement.scrollHeight; fondo = Math.max(fondo, Math.min(100, Math.round((scrollY + innerHeight) / h * 100))); }
  addEventListener('scroll', scorri, { passive: true });

  setInterval(function () {
    var ora = Date.now(), dt = Math.min(2, (ora - prima) / 1000); prima = ora;
    if (document.hidden || ora - mossa > 45000) return; // scheda nascosta o persona ferma da 45 s: non conta
    scorri(); attivo += dt;
    var viste = parti.map(function (p) { var r = p.getBoundingClientRect(); return Math.max(0, Math.min(r.bottom, innerHeight) - Math.max(r.top, 0)); });
    var tot = viste.reduce(function (a, b) { return a + b; }, 0); if (!tot) return;
    parti.forEach(function (p, i) { if (viste[i]) tempi[p.dataset.parte] = (tempi[p.dataset.parte] || 0) + dt * viste[i] / tot; });
  }, 500);

  function invia() {
    if (attivo < 2) return;
    var s = {}; Object.keys(tempi).forEach(function (k) { s[k] = Math.round(tempi[k] * 10) / 10; });
    var corpo = JSON.stringify({ v: id, a: Math.round(attivo * 10) / 10, p: fondo, s: s, e: eventi });
    if (corpo === inviato) return; inviato = corpo;
    if (!navigator.sendBeacon || !navigator.sendBeacon(url, corpo)) fetch(url, { method: 'POST', body: corpo, keepalive: true }).catch(function () {});
  }
  setInterval(invia, 5000);
  document.addEventListener('visibilitychange', function () { if (document.hidden) invia(); });
  addEventListener('pagehide', invia);
})();
