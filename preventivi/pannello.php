<?php
if (!defined('FF')) { http_response_code(404); exit; }
require __DIR__ . '/pubblica.php';
require __DIR__ . '/modelli.php';
$v = trim(substr($via, 9), '/'); // dopo /pannello
function vai($d) { header('Location: ' . $d, true, 303); exit; }
function campo_csrf() { return '<input type="hidden" name="csrf" value="' . csrf() . '">'; }
function guscio($t, $attivo = '') {
    testata($t . ' · Preventivi', 'pannello');
    echo '<header class="testa"><a class="marchio" href="/pannello"><img src="/static/logo.svg" alt="" width="34" height="28"><b>Preventivi</b></a><nav><a href="/pannello/impostazioni">Impostazioni</a><form method="post" action="/pannello/esci">' . campo_csrf() . '<button class="link">Esci</button></form><a class="pieno" href="/pannello/nuovo">Nuovo preventivo</a></nav></header><main>';
}
function fine_guscio($js = true) { echo '</main>' . ($js ? '<script src="/static/pannello.js?v=' . filemtime(__DIR__ . '/static/pannello.js') . '" defer></script>' : '') . '</body></html>'; }
function stato($p) {
    if ($p['stato'] === 'accettato') return ['Accettato', 'ok'];
    if ($p['stato'] === 'archiviato') return ['Archiviato', 'spento'];
    if ($p['stato'] === 'bozza') return ['Bozza', 'spento'];
    if (scaduto($p)) return ['Scaduto', 'no'];
    return $p['aperto_il'] ? ['Letto', 'caldo'] : ['Mai aperto', 'attesa'];
}
function etichetta($p) { [$t, $c] = stato($p); return "<span class=\"stato $c\">$t</span>"; }

/* ---- senza accesso: scelta password (link usa e getta) e login ---- */
if (preg_match('~^attiva/([a-f0-9]{48})$~', $v, $m)) {
    $ok = hash_equals(imp('attiva_hash', 'x'), hash('sha256', $m[1])) && (int)imp('attiva_scade', 0) > time(); $err = '';
    if ($ok && $post) {
        $pw = (string)($_POST['password'] ?? '');
        if (mb_strlen($pw) < 10) $err = 'Servono almeno 10 caratteri.';
        elseif ($pw !== ($_POST['password2'] ?? '')) $err = 'Le due password non coincidono.';
        else { imp_salva('password', password_hash($pw, PASSWORD_DEFAULT)); imp_salva('attiva_hash', 'x'); q('DELETE FROM sessioni'); entra(); vai('/pannello'); }
    }
    testata('Scegli la password', 'pannello'); echo '<main class="porta"><img src="/static/logo.svg" alt="" width="58" height="48">';
    if (!$ok) echo '<h1>Link <em>non valido</em></h1><p>È già stato usato oppure è scaduto.</p><p><a href="/pannello">Vai all\'accesso</a></p>';
    else echo '<h1>Scegli la tua <em>password</em></h1>' . ($err ? '<p class="errore" role="alert">' . h($err) . '</p>' : '') . '<form method="post"><label>Password (almeno 10 caratteri)<input type="password" name="password" minlength="10" autocomplete="new-password" required autofocus></label><label>Ripeti la password<input type="password" name="password2" minlength="10" autocomplete="new-password" required></label><button class="pieno">Salva ed entra</button></form>';
    echo '</main></body></html>'; exit;
}
if (!sessione()) {
    $err = '';
    if ($post && $v === '') {
        if (troppi('login', 8, 900)) $err = 'Troppi tentativi: riprova tra 15 minuti.';
        elseif (imp('password') && password_verify((string)($_POST['password'] ?? ''), imp('password'))) { entra(); vai('/pannello'); }
        else { segna('login'); $err = 'Password non corretta.'; }
    } elseif ($v !== '') vai('/pannello');
    testata('Accesso', 'pannello');
    echo '<main class="porta"><img src="/static/logo.svg" alt="" width="58" height="48"><h1>I tuoi <em>preventivi</em></h1>' . ($err ? '<p class="errore" role="alert">' . h($err) . '</p>' : '') . '<form method="post" action="/pannello"><label>Password<input type="password" name="password" autocomplete="current-password" required autofocus></label><button class="pieno">Entra</button></form></main></body></html>'; exit;
}
if ($post) verifica_csrf();

/* ---- elenco ---- */
if ($v === '' || $v === 'archivio') {
    $arch = $v === 'archivio';
    $r = q("SELECT p.*, COUNT(v.id) visite, COALESCE(SUM(v.attivo),0) tempo, COALESCE(MAX(v.scroll),0) scroll, MAX(v.ultimo) ultima FROM preventivi p LEFT JOIN visite v ON v.preventivo=p.id WHERE p.stato" . ($arch ? "='archiviato'" : "!='archiviato'") . " GROUP BY p.id ORDER BY COALESCE(MAX(v.ultimo),p.modificato) DESC")->fetchAll();
    guscio($arch ? 'Archivio' : 'Elenco'); $ap = array_filter($r, fn($p) => $p['stato'] === 'pubblicato' && !scaduto($p)); $ac = array_filter($r, fn($p) => $p['stato'] === 'accettato');
    echo $arch ? '<h1>Preventivi <em>archiviati</em></h1>' : '<h1>I tuoi <em>preventivi</em></h1>';
    if (!$arch && $r) echo '<p class="riassunto">In attesa di risposta: <b>' . count($ap) . '</b> per <b>' . euro(array_sum(array_column($ap, 'totale'))) . '</b>. Accettati: <b>' . count($ac) . '</b> per <b>' . euro(array_sum(array_column($ac, 'totale'))) . '</b>.</p>';
    if (!$r) echo '<div class="vuoto"><p>' . ($arch ? 'L\'archivio è vuoto.' : 'Non c\'è ancora nessun preventivo.') . '</p>' . ($arch ? '' : '<a class="pieno" href="/pannello/nuovo">Crea il primo</a>') . '</div>';
    else {
        echo '<table class="elenco"><thead><tr><th>Cliente</th><th>Stato</th><th class="n">Totale</th><th class="n">Visite</th><th class="n">Lettura</th><th class="n">Scroll</th><th>Ultima visita</th></tr></thead><tbody>';
        foreach ($r as $p) echo '<tr><td><a href="/pannello/' . $p['id'] . '"><b>' . h($p['cliente']) . '</b><span>' . h(titolo_piano($p['oggetto'])) . '</span></a></td><td>' . etichetta($p) . '</td><td class="n" data-l="Totale">' . euro($p['totale']) . '</td><td class="n" data-l="Visite">' . $p['visite'] . '</td><td class="n" data-l="Lettura">' . ($p['visite'] ? durata($p['tempo']) : '–') . '</td><td class="n" data-l="Scroll">' . ($p['visite'] ? $p['scroll'] . '%' : '–') . '</td><td data-l="Ultima visita">' . quando($p['ultima']) . '</td></tr>';
        echo '</tbody></table>';
    }
    echo '<p class="sotto">' . ($arch ? '<a href="/pannello">Torna all\'elenco</a>' : '<a href="/pannello/archivio">Archivio</a>') . '</p>'; fine_guscio(); exit;
}
if ($v === 'esci' && $post) { q('DELETE FROM sessioni WHERE hash=?', [hash('sha256', sessione())]); vai('/pannello'); }
if ($v === 'impostazioni') {
    if ($post) { foreach (['iban' => 40, 'beneficiario' => 120, 'email_avvisi' => 160] as $k => $n) imp_salva($k, mb_substr(trim((string)($_POST[$k] ?? '')), 0, $n)); vai('/pannello/impostazioni?salvato'); }
    guscio('Impostazioni'); echo '<h1>Impo<em>stazioni</em></h1>' . (isset($_GET['salvato']) ? '<p class="fatto" role="status">Salvato.</p>' : '') . '<form class="scheda stretta" method="post">' . campo_csrf();
    foreach (['iban' => 'IBAN', 'beneficiario' => 'Beneficiario', 'email_avvisi' => 'Email per gli avvisi (prima apertura e accettazione)'] as $k => $t) echo "<label>$t<input name=\"$k\" value=\"" . h(imp($k)) . '"></label>';
    echo '<button class="pieno">Salva</button></form>'; fine_guscio(); exit;
}

/* ---- creazione e modifica ---- */
function editor($t, $p, $d, $az) {
    guscio($t); $d['cliente'] = $p['cliente']; $d['oggetto'] = $p['oggetto'];
    echo '<h1>' . titolo($t) . '</h1><p class="aiuto">Tra *asterischi* la parte arancio dei titoli. Nei testi: "- " per gli elenchi, **grassetto**.</p>
    <form method="post" action="' . $az . '" id="editor" data-inizio="' . h(json_encode(['sezioni' => $d['sezioni'], 'voci' => $d['voci']], JSON_UNESCAPED_UNICODE)) . '">' . campo_csrf() . '<input type="hidden" name="righe">
    <div class="scheda griglia"><label>Cliente<input name="cliente" required maxlength="160" value="' . h($p['cliente']) . '"></label><label>Titolo<input name="oggetto" required maxlength="240" value="' . h($p['oggetto']) . '"></label><label>Data<input type="date" name="data" required value="' . h($p['data']) . '"></label><label>Valido fino al<input type="date" name="scade" required value="' . h($p['scade']) . '"></label><label class="largo">Introduzione<textarea name="intro" rows="5">' . h($d['intro']) . '</textarea></label></div>
    <h2>Parti descrittive</h2><div id="sezioni"></div><button type="button" class="leggero" data-aggiungi="sezioni">Aggiungi una parte</button>
    <h2>Voci e prezzi</h2><div id="voci"></div><button type="button" class="leggero" data-aggiungi="voci">Aggiungi una voce</button><p class="somma">Totale <b id="somma"></b></p>
    <h2>Pagamento e condizioni</h2><div class="scheda griglia"><label>Acconto %<input type="number" name="acconto" min="0" max="100" value="' . (int)$d['acconto'] . '"></label><label>Saldo entro giorni (0 = a fine lavori)<input type="number" name="saldo_giorni" min="0" max="365" value="' . (int)($d['saldo_giorni'] ?? 0) . '"></label><label>Causale del bonifico<input name="causale" maxlength="200" value="' . h($d['causale']) . '"></label><label class="largo">Testo sul pagamento<textarea name="pagamento" rows="2">' . h($d['pagamento']) . '</textarea></label><label class="largo">Nota sotto il totale<textarea name="nota_prezzi" rows="2">' . h($d['nota_prezzi']) . '</textarea></label><label class="largo">Termini e condizioni<textarea name="termini" rows="6">' . h($d['termini']) . '</textarea></label></div>
    <div class="barra"><button class="pieno">Salva</button><a href="' . (isset($p['id']) ? '/pannello/' . $p['id'] : '/pannello') . '">Annulla</a></div></form>';
    fine_guscio();
}
function dal_form() { $r = json_decode((string)($_POST['righe'] ?? ''), true); if (!is_array($r)) { http_response_code(400); exit('Dati non validi: torna indietro e riprova.'); } return ['sezioni' => $r['sezioni'] ?? [], 'voci' => $r['voci'] ?? []] + $_POST; }
if ($v === 'nuovo/sito') {
    if ($post) {
        $f = $_POST; $f['extra'] = array_intersect_key((array)($_POST['extra'] ?? []), array_filter((array)($_POST['usa'] ?? [])));
        vai('/pannello/' . crea_o_salva(pacchetto_sito($f)));
    }
    guscio('Pacchetto sito web');
    echo '<h1>Pacchetto <em>sito web</em></h1><p class="aiuto">Compila e il preventivo è pronto, con tutti i testi. Dopo puoi sempre modificarlo.</p>
    <form method="post" id="pacchetto">' . campo_csrf() . '<div class="scheda griglia"><label>Cliente<input name="cliente" required maxlength="160" autofocus></label><label>Nome o indirizzo del sito<input name="sito" maxlength="120" placeholder="es. officinarossi.it"></label>
    <fieldset class="scelte largo"><legend>Tipo di lavoro</legend><label class="spunta"><input type="radio" name="tipo" value="nuovo" checked>Sito nuovo</label><label class="spunta"><input type="radio" name="tipo" value="restyling">Restyling di un sito esistente</label></fieldset>
    <label>Prezzo in €<input type="number" name="prezzo" required min="1" step="any" value="' . SITO_BASE . '"></label><label>Consegna in giorni lavorativi<input type="number" name="giorni" required min="1" max="365" value="' . SITO_GIORNI . '"></label><p class="avv largo" id="sotto-base" hidden>Sei sotto la tua base di 1.500 €.</p>
    <label class="largo">Pagine previste (facoltativo)<input name="pagine" maxlength="1500" placeholder="Home, Chi siamo, Servizi, Contatti"></label></div><h2>Aggiunte</h2><div class="scheda">';
    foreach (extra_sito() as $k => $e) echo '<div class="extra" data-extra' . ($e['annuale'] ? ' data-annuale="1"' : '') . '><label class="spunta"><input type="checkbox" name="usa[' . $k . ']" value="1"><span>' . h($e['nome']) . '</span></label><input type="number" name="extra[' . $k . ']" min="1" step="any" value="' . $e['prezzo'] . '" placeholder="€" aria-label="Prezzo ' . h($e['nome']) . '"><span>' . ($e['annuale'] ? "all'anno" : '') . '</span></div>';
    echo '</div><p class="somma">Totale <b id="totale-pacchetto"></b></p><div class="barra"><button class="pieno">Crea il preventivo</button><a href="/pannello/nuovo">Annulla</a></div></form>'; fine_guscio(); exit;
}
if ($v === 'nuovo') {
    if ($post) vai('/pannello/' . crea_o_salva(dal_form()));
    $k = $_GET['modello'] ?? ''; $mm = modelli();
    if (!is_string($k) || !isset($mm[$k])) { guscio('Nuovo'); echo '<h1>Da dove <em>parti?</em></h1><div class="modelli"><a href="/pannello/nuovo/sito"><b>Sito web</b><span>Pacchetto standard da ' . euro(SITO_BASE) . ': metti cliente e prezzo</span></a>'; foreach ($mm as $c => $x) echo '<a href="/pannello/nuovo?modello=' . $c . '"><b>' . h($x['nome']) . '</b><span>' . (count($x['sezioni']) ? count($x['sezioni']) . (count($x['sezioni']) === 1 ? ' parte' : ' parti') . ' già scritte, metti cliente e prezzo' : 'Scrivi tutto da zero') . '</span></a>'; echo '</div>'; fine_guscio(); exit; }
    editor('Nuovo *preventivo*', ['cliente' => '', 'oggetto' => $mm[$k]['oggetto'], 'data' => date('Y-m-d'), 'scade' => date('Y-m-d', strtotime('+15 days'))], $mm[$k], '/pannello/nuovo'); exit;
}

/* ---- singolo preventivo ---- */
if (!preg_match('~^(\d+)(?:/(modifica|mappa|stato|duplica|elimina))?$~', $v, $m) || !($p = q('SELECT * FROM preventivi WHERE id=?', [$m[1]])->fetch())) { http_response_code(404); guscio('Non trovato'); echo '<h1>Preventivo <em>non trovato</em></h1>'; fine_guscio(); exit; }
$az = $m[2] ?? ''; $qui = '/pannello/' . $p['id']; $d = json_decode($p['dati'], true);
if ($az === 'modifica') {
    if ($p['stato'] === 'accettato') vai($qui);
    if ($post) { crea_o_salva(dal_form(), $p['id']); vai($qui); }
    editor('Modifica *preventivo*', $p, $d, $qui . '/modifica'); exit;
}
if ($az === 'mappa') { pagina($p, statistiche($p)); exit; }
if ($post && $az === 'stato') { $s = $_POST['stato'] ?? ''; if (in_array($s, ['bozza', 'pubblicato', 'archiviato'], true)) { if ($s !== 'archiviato' && $p['accettazione']) $s = 'accettato'; q('UPDATE preventivi SET stato=?,modificato=? WHERE id=?', [$s, adesso(), $p['id']]); } vai($qui); }
if ($post && $az === 'duplica') vai('/pannello/' . crea_o_salva(['cliente' => $p['cliente'], 'oggetto' => $p['oggetto']] + $d) . '/modifica');
if ($post && $az === 'elimina') { if ($p['stato'] === 'archiviato' && !$p['accettazione']) q('DELETE FROM preventivi WHERE id=?', [$p['id']]); vai('/pannello/archivio'); }
if ($az !== '') vai($qui);

$s = statistiche($p); $n = count($s['visite']); $url = indirizzo($p); $acc = $p['accettazione'] ? json_decode($p['accettazione'], true) : null;
$bt = fn($a, $t, $st = '', $cl = 'leggero') => '<form method="post" action="' . $qui . '/' . $a . '">' . campo_csrf() . ($st ? '<input type="hidden" name="stato" value="' . $st . '">' : '') . '<button class="' . $cl . '">' . $t . '</button></form>';
guscio($p['cliente']);
echo '<div class="capo"><div><p>' . etichetta($p) . ' ' . h($p['cliente']) . '</p><h1>' . titolo($p['oggetto']) . '</h1><p><b>' . euro($p['totale']) . '</b>' . (canone($d) ? ', poi ' . euro(canone($d)) . " all'anno dal secondo" : '') . ', valido fino al ' . giorno($p['scade']) . '</p></div></div><div class="azioni">';
if ($p['stato'] === 'bozza') echo $bt('stato', 'Pubblica il link', 'pubblicato', 'pieno');
echo '<a class="leggero" href="' . h($url) . '" target="_blank" rel="noopener">' . ($p['stato'] === 'bozza' ? 'Anteprima' : 'Apri') . '</a>';
if ($p['stato'] !== 'accettato' && !$acc) echo '<a class="leggero" href="' . $qui . '/modifica">Modifica</a>';
echo $bt('duplica', 'Duplica');
echo $p['stato'] === 'archiviato' ? $bt('stato', 'Ripristina', 'bozza') . (!$acc ? $bt('elimina', 'Elimina per sempre') : '') : $bt('stato', 'Archivia', 'archiviato');
echo '</div>';
if (in_array($p['stato'], ['pubblicato', 'accettato'], true)) echo '<div class="link-cliente"><label for="link">Link da mandare al cliente</label><div><input id="link" readonly value="' . h($url) . '"><button type="button" class="pieno" data-copia>Copia</button><a class="leggero" target="_blank" rel="noopener" href="https://wa.me/?text=' . rawurlencode('Ciao, ecco il preventivo: ' . $url) . '">WhatsApp</a></div></div>';
if ($acc) echo '<div class="accettato"><b>Accettato il ' . giorno($acc['quando']) . ' alle ' . date('H:i', strtotime($acc['quando'])) . '</b><p>' . h($acc['nome']) . ', ' . h($acc['email']) . ($acc['azienda'] ? ', ' . h($acc['azienda']) : '') . '<br><small>IP ' . h($acc['ip']) . '</small></p></div>';
if (!$n) echo '<div class="vuoto"><p>' . ($p['stato'] === 'bozza' ? 'Pubblica il link e mandalo al cliente: qui vedrai cosa legge.' : 'Il cliente non l\'ha ancora aperto.') . '</p></div>';
else {
    $top = array_filter($s['parti'], fn($x) => $x['tempo'] > 0); uasort($top, fn($a, $b) => $b['tempo'] <=> $a['tempo']);
    echo '<dl class="numeri"><div><dt>Visite</dt><dd>' . $n . '</dd></div><div><dt>Tempo di lettura</dt><dd>' . durata($s['tempo']) . '</dd></div><div><dt>Scroll massimo</dt><dd>' . $s['scroll'] . '%</dd></div><div><dt>Ultima visita</dt><dd>' . quando($s['visite'][0]['ultimo']) . '</dd></div></dl>';
    echo '<div class="fila"><h2>Dove si è fermato</h2><a class="leggero" href="' . $qui . '/mappa">Vedi la mappa sulla pagina</a></div><table class="parti"><thead><tr><th>Parte</th><th>Tempo di lettura</th><th class="n">Vista in</th></tr></thead><tbody>'; $primo = array_key_first($top);
    foreach ($s['parti'] as $nome => $x) echo '<tr' . ($nome === $primo ? ' class="primo"' : '') . '><td>' . h($nome) . '</td><td><div class="misura"><i style="width:' . round($x['tempo'] / $s['max'] * 100, 1) . '%"></i><span>' . ($x['tempo'] ? durata($x['tempo']) : 'non letta') . '</span></div></td><td class="n">' . $x['viste'] . ' su ' . $n . '</td></tr>';
    echo '</tbody></table><h2>Tutte le visite</h2><table class="elenco"><thead><tr><th>Quando</th><th>Da</th><th class="n">Lettura</th><th class="n">Scroll</th><th>Più letta</th><th>Azioni</th></tr></thead><tbody>';
    foreach ($s['visite'] as $x) { $z = $x['sezioni']; arsort($z); echo '<tr><td><b>' . quando($x['inizio']) . '</b></td><td data-l="Da">' . h($x['dispositivo'] . ', ' . $x['browser']) . '</td><td class="n" data-l="Lettura">' . durata($x['attivo']) . '</td><td class="n" data-l="Scroll">' . $x['scroll'] . '%</td><td data-l="Più letta">' . h(array_key_first($z) ?? '–') . '</td><td data-l="Azioni">' . h(implode(', ', $x['eventi']) ?: '–') . '</td></tr>'; }
    echo '</tbody></table>';
}
fine_guscio();
