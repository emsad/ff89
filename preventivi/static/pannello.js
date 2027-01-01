(function () {
  var c = document.querySelector('[data-copia]');
  if (c) c.addEventListener('click', function () { var i = document.getElementById('link'); i.select(); (navigator.clipboard ? navigator.clipboard.writeText(i.value) : Promise.reject()).catch(function () { document.execCommand('copy'); }).then(function () { c.textContent = 'Copiato'; setTimeout(function () { c.textContent = 'Copia'; }, 2000); }); });
  var pk = document.getElementById('pacchetto');
  if (pk) {
    var agg = function () {
      var b = pk.prezzo.valueAsNumber || 0; document.getElementById('sotto-base').hidden = b >= 1500;
      pk.querySelectorAll('[data-extra]').forEach(function (r) { var on = r.querySelector('[type=checkbox]').checked, n = r.querySelector('[type=number]'); n.required = on; if (on && !r.dataset.annuale) b += n.valueAsNumber || 0; });
      document.getElementById('totale-pacchetto').textContent = '€\u00a0' + b.toLocaleString('it-IT', { useGrouping: 'always' });
    };
    pk.addEventListener('input', function (e) { var r = e.target.closest('[data-extra]'); if (r && e.target.type === 'number' && e.target.value) r.querySelector('[type=checkbox]').checked = true; agg(); }); agg();
  }
  var f = document.getElementById('editor'); if (!f) return;
  var dati = JSON.parse(f.dataset.inizio), sporco = false;
  function el(t, a, figli) { var e = document.createElement(t); Object.keys(a || {}).forEach(function (k) { if (k === 'click') e.addEventListener('click', a[k]); else if (k in e && k !== 'list') e[k] = a[k]; else e.setAttribute(k, a[k]); }); (figli || []).forEach(function (x) { e.append(x); }); return e; }
  function etich(t, campo, cl) { return el('label', { className: cl || '' }, [t, campo]); }
  function riga(tipo, d) {
    var r = el('div', { className: 'scheda griglia riga-' + tipo });
    function sposta(su) { var x = su ? r.previousElementSibling : r.nextElementSibling; if (x) { su ? x.before(r) : x.after(r); sporco = true; } }
    if (tipo === 'sezioni') r.append(etich('Titolo', el('input', { className: 'c-titolo', value: d.titolo || '', maxLength: 200 }), 'largo'));
    else {
      var pr = el('input', { className: 'c-prezzo', value: d.prezzo ? String(d.prezzo).replace('.', ',') : '', inputMode: 'decimal', placeholder: '0' }), om = el('input', { className: 'c-omaggio', type: 'checkbox', checked: !!d.omaggio }), an = el('input', { className: 'c-annuale', type: 'checkbox', checked: !!d.annuale });
      r.append(etich('Voce', el('input', { className: 'c-nome', value: d.nome || '', maxLength: 200 })), etich('Prezzo in €', pr), el('div', { className: 'spunte largo' }, [el('label', { className: 'spunta' }, [om, 'Omaggio']), el('label', { className: 'spunta' }, [an, "Canone annuale (fuori dal totale)"])]));
    }
    r.append(etich('Testo', el('textarea', { className: 'c-testo', value: d.testo || '', rows: tipo === 'sezioni' ? 6 : 4 }), 'largo'),
      el('div', { className: 'strumenti largo' }, [el('button', { type: 'button', className: 'link', textContent: 'Su', click: function () { sposta(true); } }), el('button', { type: 'button', className: 'link', textContent: 'Giù', click: function () { sposta(false); } }), el('button', { type: 'button', className: 'link', textContent: 'Togli', click: function () { r.remove(); sporco = true; somma(); } })]));
    return r;
  }
  function numero(s) { s = s.replace(/[^\d.,]/g, ''); if (s.indexOf(',') >= 0) s = s.replace(/\./g, '').replace(',', '.'); else if (/^\d{1,3}(\.\d{3})+$/.test(s)) s = s.replace(/\./g, ''); return parseFloat(s) || 0; }
  function leggi() {
    var g = function (r, c) { return r.querySelector('.c-' + c); };
    return { sezioni: Array.from(document.querySelectorAll('.riga-sezioni'), function (r) { return { titolo: g(r, 'titolo').value, testo: g(r, 'testo').value }; }),
      voci: Array.from(document.querySelectorAll('.riga-voci'), function (r) { return { nome: g(r, 'nome').value, testo: g(r, 'testo').value, prezzo: numero(g(r, 'prezzo').value), omaggio: g(r, 'omaggio').checked, annuale: g(r, 'annuale').checked }; }) };
  }
  function somma() { var t = leggi().voci.reduce(function (a, v) { return a + (v.omaggio || v.annuale ? 0 : v.prezzo); }, 0); document.getElementById('somma').textContent = '€\u00a0' + t.toLocaleString('it-IT', { useGrouping: 'always' }); }
  ['sezioni', 'voci'].forEach(function (t) { dati[t].forEach(function (d) { document.getElementById(t).append(riga(t, d)); }); });
  document.querySelectorAll('[data-aggiungi]').forEach(function (b) { b.addEventListener('click', function () { var r = riga(b.dataset.aggiungi, {}); document.getElementById(b.dataset.aggiungi).append(r); r.querySelector('input').focus(); sporco = true; }); });
  f.addEventListener('input', function () { sporco = true; somma(); });
  f.addEventListener('submit', function () { f.righe.value = JSON.stringify(leggi()); sporco = false; });
  addEventListener('beforeunload', function (e) { if (sporco) e.preventDefault(); });
  somma();
})();
