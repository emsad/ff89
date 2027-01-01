<?php
if (!defined('FF')) { http_response_code(404); exit; }
function testata($t, $css = 'stile', $extra = '') {
    echo '<!DOCTYPE html><html lang="it"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>' . h($t) . '</title><link rel="icon" href="/static/logo.svg"><link rel="stylesheet" href="/static/' . $css . '.css?v=' . filemtime(__DIR__ . "/static/$css.css") . '">' . $extra . '</head><body>';
}
// schizzo di una pagina del sito, scelto dal nome
function schizzo($n) {
    $r = fn($x, $y, $w, $h, $c = 'g') => "<rect class=\"$c\" x=\"$x\" y=\"$y\" width=\"$w\" height=\"$h\" rx=\"2\"/>"; $n = mb_strtolower($n);
    if (preg_match('~contatt|preventiv|prenot~', $n)) $c = $r(14, 34, 50, 9, 's') . $r(14, 50, 44, 4) . $r(14, 58, 38, 4) . $r(14, 66, 42, 4) . $r(84, 34, 62, 11) . $r(84, 50, 62, 11) . $r(84, 66, 62, 22) . $r(84, 93, 30, 10, 'a');
    elseif (preg_match('~serviz|prodott|catalog|shop|negozio|lavori|portfolio|progett|soluzion~', $n)) $c = $r(14, 32, 64, 9, 's') . implode('', array_map(fn($i) => $r(14 + 46 * ($i % 3), 50 + 29 * intdiv($i, 3), 40, 23, $i === 1 ? 'a' : 'g'), range(0, 5)));
    elseif (preg_match('~chi |azienda|storia|team|studio|about~', $n)) $c = $r(14, 32, 56, 72, 'a') . $r(82, 38, 58, 9, 's') . $r(82, 55, 64, 4) . $r(82, 64, 58, 4) . $r(82, 73, 62, 4) . $r(82, 82, 40, 4);
    elseif (preg_match('~blog|news|notizi|articol|faq|domand~', $n)) $c = implode('', array_map(fn($i) => $r(14, 32 + 26 * $i, 32, 20, $i ? 'g' : 'a') . $r(54, 34 + 26 * $i, 70, 6, 's') . $r(54, 45 + 26 * $i, 88, 4), range(0, 2)));
    elseif (preg_match('~home~', $n)) $c = $r(0, 18, 160, 52, 's') . $r(14, 30, 78, 9, 'b') . $r(14, 43, 54, 5, 'b') . $r(14, 54, 28, 9, 'a') . $r(14, 79, 40, 25) . $r(60, 79, 40, 25) . $r(106, 79, 40, 25);
    else $c = $r(14, 32, 90, 9, 's') . $r(14, 48, 132, 30, 'a') . $r(14, 85, 120, 4) . $r(14, 94, 104, 4);
    return '<svg viewBox="0 0 160 112" aria-hidden="true">' . $r(14, 7, 12, 5, 'a') . $r(104, 8, 11, 3) . $r(119, 8, 11, 3) . $r(134, 8, 12, 3) . $c . '</svg>';
}
// una parte descrittiva: la composizione dipende da cosa contiene
function parte($s, $i, $attr, $ultima) {
    $righe = array_values(array_filter(array_map('trim', explode("\n", $s['testo'])), 'strlen')); $voci = preg_grep('~^[-•]\s~u', $righe); $solo = $righe && count($voci) === count($righe);
    $pagine = $solo && mb_stripos($s['titolo'], 'pagin') !== false && !array_filter($righe, fn($x) => mb_strlen($x) > 40 || strpos($x, '**') !== false);
    $et = $solo && count(preg_grep('~^[-•]\s+\*\*~u', $righe)) === count($righe);
    $c = $pagine ? 'pagine' : ($et && count($righe) === 3 ? 'terna' : 'affianco');
    echo '<section class="banda ' . $c . ($pagine || $ultima ? ' tinta' : '') . '" id="p' . $i . '"' . $attr . '><div class="dentro"><h2>' . titolo($s['titolo']) . '</h2><div class="corpo">';
    if ($pagine) { echo '<ul class="schizzi">'; foreach ($righe as $x) { $n = trim(mb_substr($x, 1)); echo '<li>' . schizzo($n) . '<span>' . h($n) . '</span></li>'; } echo '</ul>'; }
    else echo testo($s['testo']);
    echo '</div></div></section>';
}
// $mappa = statistiche: colora le parti in base al tempo di lettura (solo pannello)
function pagina($p, $mappa = null, $errore = '') {
    $d = json_decode($p['dati'], true); $io = (bool)sessione(); $can = canone($d); $acc = $p['accettazione'] ? json_decode($p['accettazione'], true) : null;
    $attr = function ($n) use ($mappa) {
        $a = ' data-parte="' . h($n) . '"'; if (!$mappa) return $a;
        $x = $mappa['parti'][$n] ?? ['tempo' => 0, 'viste' => 0]; $k = round(.05 + .4 * $x['tempo'] / $mappa['max'], 3);
        return $a . ' data-calore="' . h($x['tempo'] ? durata($x['tempo']) . ' · vista in ' . $x['viste'] . ' su ' . count($mappa['visite']) : 'non letta') . '" style="--calore:' . ($x['tempo'] ? $k : 0) . '"';
    };
    $wa = 'https://wa.me/393335387338?text=' . rawurlencode('Ciao Fabio, ho una domanda sul preventivo "' . titolo_piano($p['oggetto']) . '".');
    $og = '<meta property="og:title" content="' . h('Preventivo per ' . $p['cliente']) . '"><meta property="og:description" content="' . h(titolo_piano($p['oggetto']) . ' · Fabio Fregoni') . '">';
    testata(titolo_piano($p['oggetto']) . ' · ' . $p['cliente'], 'stile', $og);
    if ($mappa) echo '<div class="avviso">Mappa di lettura: più una parte è arancione, più è stata letta. <a href="/pannello/' . $p['id'] . '">Torna ai dati</a></div>';
    elseif ($io) echo '<div class="avviso">' . ($p['stato'] === 'bozza' ? 'Bozza: il cliente non la vede ancora.' : 'Sei tu: questa visita non viene contata.') . ' <a href="/pannello/' . $p['id'] . '">Vai al pannello</a></div>';
    ?>
<div class="copertina"<?= $attr('Apertura') ?>>
<header class="testa"><a class="marchio" href="https://fabiofregoni.com" target="_blank" rel="noopener"><img src="/static/logo.svg" alt="" width="34" height="28"><b>Fabio Fregoni</b></a><nav><button type="button" class="leggero" data-stampa>Salva in PDF</button><?php if ($p['stato'] === 'pubblicato' && !scaduto($p)): ?><a class="chiaro" href="#accetta">Accetta</a><?php endif ?></nav></header>
<div class="apri">
  <img class="segno" src="/static/logo.svg" alt="">
  <p class="per">Preventivo per <b><?= h($p['cliente']) ?></b></p>
  <h1 style="--l:<?= max(10, ...array_map('mb_strlen', preg_split('~\s+~u', titolo_piano($p['oggetto'])))) ?>"><?= titolo($p['oggetto']) ?></h1>
  <div class="sotto-titolo"><div class="intro"><?= testo($d['intro']) ?></div>
  <dl><div><dt>Data</dt><dd><?= giorno($p['data']) ?></dd></div><div><dt>Valido fino al</dt><dd><?= giorno($p['scade']) ?></dd></div></dl></div>
</div></div>
<?php
    $tutto = implode("\n", array_column($d['sezioni'], 'testo')); $breve = [];
    if (preg_match('~(\d+)\s+giorni\s+lavorativi~u', $tutto, $m)) $breve[] = [$m[1], 'giorni lavorativi per la consegna'];
    if (preg_match('~(\d+)\s+cicl\w+\s+di\s+revision~u', $tutto, $m)) $breve[] = [$m[1], 'cicli di revisioni inclusi'];
    if ($d['acconto'] > 0 && $d['acconto'] < 100) $breve[] = [$d['acconto'] . '%', 'di acconto alla conferma'];
    if ($breve): ?><dl class="breve"><?php foreach ($breve as [$a, $b]): ?><div><dt><?= h($b) ?></dt><dd><?= h($a) ?></dd></div><?php endforeach ?></dl><?php endif ?>
<div class="guida"><div class="dentro"><details><summary><span data-qui>Indice</span></summary><ol><?php foreach ($d['sezioni'] as $i => $s): ?><li><a href="#p<?= $i + 1 ?>"><?= h(titolo_piano($s['titolo'])) ?></a></li><?php endforeach ?><li><a href="#investimento">Investimento</a></li><li><a href="#pagamento">Pagamento</a></li><?php if ($d['termini'] !== ''): ?><li><a href="#condizioni">Condizioni</a></li><?php endif ?><li><a href="#accetta">Conferma</a></li></ol></details><?php if ($p['stato'] === 'pubblicato' && !scaduto($p)): ?><a class="pieno" href="#accetta">Accetta</a><?php endif ?></div></div>
<main>
<?php foreach ($d['sezioni'] as $i => $s) parte($s, $i + 1, $attr(titolo_piano($s['titolo'])), $i > 0 && $i === count($d['sezioni']) - 1); ?>
<div class="investimento" id="investimento"><div class="dentro"><h2>Il tuo <em>investimento</em></h2>
<?php foreach ($d['voci'] as $v): ?>
  <section class="voce"<?= $attr('Voce: ' . $v['nome']) ?>><div><h3><?= h($v['nome']) ?></h3><div class="corpo"><?= testo($v['testo']) ?></div></div><p class="prezzo"><?= $v['omaggio'] ? 'Omaggio' : euro($v['prezzo']) . (empty($v['annuale']) ? '' : '<small>primo anno</small>') ?></p></section>
<?php endforeach ?>
  <section class="totale"<?= $attr('Totale') ?>><p>Totale</p><p class="cifra"><?= euro($p['totale']) ?></p><?php if ($can): ?><p class="canone">Comprende il primo anno di <?= h(annuali($d)) ?>. Dal secondo anno: <?= euro($can) ?> all'anno.</p><?php endif; if ($d['nota_prezzi'] !== ''): ?><p class="nota"><?= inline($d['nota_prezzi']) ?></p><?php endif ?></section>
</div></div>
<section class="banda affianco" id="pagamento"<?= $attr('Pagamento') ?>><div class="dentro"><h2>Modalità di <em>pagamento</em></h2><div class="corpo">
<?php $a = round($p['totale'] * $d['acconto'] / 100, 2); if ($d['acconto'] > 0 && $d['acconto'] < 100): ?>
  <div class="rate" style="--acconto:<?= $d['acconto'] ?>fr;--saldo:<?= 100 - $d['acconto'] ?>fr"><div><b><?= euro($a) ?></b><span>Acconto del <?= $d['acconto'] ?>% alla conferma</span></div><div><b><?= euro($p['totale'] - $a) ?></b><span>Saldo a fine lavori</span></div></div>
<?php endif; echo testo($d['pagamento']); if (imp('iban')): ?>
  <dl class="banca"><div><dt>IBAN</dt><dd><?= h(imp('iban')) ?></dd></div><div><dt>Beneficiario</dt><dd><?= h(imp('beneficiario')) ?></dd></div><?php if ($d['causale'] !== ''): ?><div><dt>Causale</dt><dd><?= h($d['causale']) ?></dd></div><?php endif ?></dl>
<?php endif ?></div></div></section>
<?php if ($d['termini'] !== ''): ?><section class="banda affianco filo" id="condizioni"<?= $attr('Condizioni') ?>><div class="dentro"><h2>Termini e <em>condizioni</em></h2><div class="corpo"><?= testo($d['termini']) ?></div></div></section><?php endif ?>
<section class="accetta" id="accetta"<?= $attr('Accettazione') ?>><div class="dentro">
<?php if ($acc): ?>
  <h2>Preventivo <em>accettato</em></h2><p>Confermato da <b><?= h($acc['nome']) ?></b> il <?= giorno($acc['quando']) ?> alle <?= date('H:i', strtotime($acc['quando'])) ?>. Grazie, ti contatto io per partire.</p>
<?php elseif (scaduto($p)): ?>
  <h2>Preventivo <em>scaduto</em></h2><p>Era valido fino al <?= giorno($p['scade']) ?>. Scrivimi e lo aggiorniamo insieme.</p>
<?php else: ?>
  <div class="invito"><h2>Partiamo <em>insieme?</em></h2><p>Compila il modulo per confermare. Hai un dubbio? Scrivimi prima, ti rispondo io.</p></div><div class="modulo">
  <?php if ($errore): ?><p class="errore" role="alert"><?= h($errore) ?></p><?php endif ?>
  <form method="post" action="/<?= slug($p['cliente']) . '-' . $p['token'] ?>/accetta"><input type="hidden" name="versione" value="<?= impronta($p) ?>">
    <label>Nome e cognome<input name="nome" required maxlength="120" autocomplete="name" value="<?= h($_POST['nome'] ?? '') ?>"></label>
    <label>Email<input name="email" type="email" required maxlength="160" autocomplete="email" value="<?= h($_POST['email'] ?? '') ?>"></label>
    <label class="largo">Azienda e partita IVA <small>(se le hai)</small><input name="azienda" maxlength="200" autocomplete="organization" value="<?= h($_POST['azienda'] ?? '') ?>"></label>
    <label class="spunta largo"><input type="checkbox" name="ok" value="1" required><span>Accetto il preventivo di <b><?= euro($p['totale']) ?></b><?= $can ? ', compreso il primo anno di ' . h(annuali($d)) . ' (dal secondo <b>' . euro($can) . "</b> all'anno)," : '' ?> e le condizioni riportate in questa pagina.</span></label>
    <button class="pieno grande"<?= $io ? ' disabled' : '' ?>>Accetto il preventivo</button>
    <small class="largo">Salvo questi dati con data, ora e indirizzo IP, come prova della conferma.</small>
  </form></div>
<?php endif ?>
</div></section>
</main>
<footer><p><a href="<?= h($wa) ?>" target="_blank" rel="noopener" data-evento="Ha aperto WhatsApp">Scrivimi su WhatsApp</a><a href="mailto:info@fabiofregoni.com" data-evento="Ha cliccato l'email">info@fabiofregoni.com</a><a href="tel:+393335387338" data-evento="Ha cliccato il telefono">333 538 7338</a></p><p>Fabio Fregoni · Via Mazzini, 25020 Poncarale (BS) · P.IVA 04573400985</p><p class="trasparenza">Vedo quando questa pagina viene aperta e quali parti vengono lette, così so cosa spiegarti meglio. Niente cookie e niente dati a terzi. <a href="https://fabiofregoni.com/privacy/" target="_blank" rel="noopener">Privacy</a></p></footer>
<script src="/static/leggi.js?v=<?= filemtime(__DIR__ . '/static/leggi.js') ?>" data-traccia="<?= !$io && $p['stato'] !== 'bozza' ? '/' . $p['token'] . '/lettura' : '' ?>" defer></script>
</body></html>
<?php }

function registra($p) {
    http_response_code(204);
    if (sessione() || $p['stato'] === 'bozza') return;
    $j = json_decode(file_get_contents('php://input', false, null, 0, 20000), true);
    if (!is_array($j) || !preg_match('~^[a-f0-9]{16}$~', (string)($j['v'] ?? ''))) return;
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
    if (preg_match('~bot|crawl|spider|preview|headless|facebookexternal~i', $ua) && !getenv('FF_CASA')) return;
    $noti = array_flip(parti($p)); $sez = [];
    foreach ((array)($j['s'] ?? []) as $n => $s) if (isset($noti[$n]) && is_numeric($s)) $sez[$n] = round(max(0, min(14400, (float)$s)), 1);
    $ev = array_values(array_unique(array_filter((array)($j['e'] ?? []), fn($e) => in_array($e, ['Ha aperto WhatsApp', "Ha cliccato l'email", 'Ha cliccato il telefono', 'Ha salvato il PDF', 'Ha iniziato a compilare', 'Ha premuto Accetta'], true))));
    $attivo = is_numeric($j['a'] ?? null) ? max(0, min(14400, (float)$j['a'])) : 0; $scr = is_numeric($j['p'] ?? null) ? max(0, min(100, (int)$j['p'])) : 0;
    $nuova = !q('SELECT 1 FROM visite WHERE preventivo=? AND vid=?', [$p['id'], $j['v']])->fetchColumn();
    if ($nuova) { if (troppi('visita', 60, 3600)) return; segna('visita'); }
    $disp = preg_match('~iPad|Tablet~i', $ua) ? 'Tablet' : (preg_match('~Mobi|Android|iPhone~i', $ua) ? 'Telefono' : 'Computer');
    $br = preg_match('~Edg/~', $ua) ? 'Edge' : (preg_match('~Firefox|FxiOS~', $ua) ? 'Firefox' : (preg_match('~Chrome|CriOS~', $ua) ? 'Chrome' : (preg_match('~Safari~', $ua) ? 'Safari' : 'Altro')));
    q('INSERT INTO visite(preventivo,vid,inizio,ultimo,attivo,scroll,dispositivo,browser,sezioni,eventi) VALUES(?,?,?,?,?,?,?,?,?,?)
       ON CONFLICT(preventivo,vid) DO UPDATE SET ultimo=excluded.ultimo,attivo=excluded.attivo,scroll=MAX(scroll,excluded.scroll),sezioni=excluded.sezioni,eventi=excluded.eventi WHERE excluded.attivo>=attivo',
      [$p['id'], $j['v'], adesso(), adesso(), $attivo, $scr, $disp, $br, json_encode($sez, JSON_UNESCAPED_UNICODE), json_encode($ev, JSON_UNESCAPED_UNICODE)]);
    if (q('UPDATE preventivi SET aperto_il=? WHERE id=? AND aperto_il IS NULL', [adesso(), $p['id']])->rowCount()) avvisa($p['cliente'] . ' ha aperto il preventivo', titolo_piano($p['oggetto']) . "\n" . euro($p['totale']) . "\n\nGuarda cosa sta leggendo:\n" . base() . '/pannello/' . $p['id']);
}

function accetta($p) {
    if (sessione() || $p['stato'] !== 'pubblicato' || scaduto($p)) { header('Location: ' . indirizzo($p) . '#accetta', true, 303); return; }
    $f = fn($k, $n) => mb_substr(trim(str_replace(["\r", "\n", "\0"], ' ', is_string($_POST[$k] ?? null) ? $_POST[$k] : '')), 0, $n);
    $a = ['nome' => $f('nome', 120), 'email' => $f('email', 160), 'azienda' => $f('azienda', 200)];
    if (mb_strlen($a['nome']) < 3 || !filter_var($a['email'], FILTER_VALIDATE_EMAIL) || empty($_POST['ok'])) { http_response_code(422); pagina($p, null, 'Controlla nome, email e la casella di conferma.'); return; }
    // se nel frattempo il preventivo è cambiato, va riletto prima di accettare
    if (!hash_equals(impronta($p), is_string($_POST['versione'] ?? null) ? $_POST['versione'] : '')) { http_response_code(409); pagina($p, null, 'Il preventivo è stato aggiornato mentre lo leggevi: ricontrollalo e conferma di nuovo.'); return; }
    $a += ['quando' => adesso(), 'ip' => $_SERVER['REMOTE_ADDR'] ?? '', 'impronta' => impronta($p)];
    if (q("UPDATE preventivi SET stato='accettato',accettazione=? WHERE id=? AND stato='pubblicato' AND dati=? AND cliente=? AND oggetto=?", [json_encode($a, JSON_UNESCAPED_UNICODE), $p['id'], $p['dati'], $p['cliente'], $p['oggetto']])->rowCount())
        avvisa('ACCETTATO: ' . $p['cliente'] . ', ' . euro($p['totale']), titolo_piano($p['oggetto']) . "\n\nNome: {$a['nome']}\nEmail: {$a['email']}\nAzienda: {$a['azienda']}\n\n" . base() . '/pannello/' . $p['id']);
    header('Location: ' . indirizzo($p) . '#accetta', true, 303);
}
