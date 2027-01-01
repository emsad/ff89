<?php
// Funzioni comuni: dati, sicurezza, testo, email. I dati stanno FUORI dalla cartella pubblica.
if (!defined('FF')) { http_response_code(404); exit; }
date_default_timezone_set('Europe/Rome');
mb_internal_encoding('UTF-8');

function casa() { // cartella del dominio, sopra public_html
    return getenv('FF_CASA') ?: preg_replace('~/public_html(/.*)?$~', '', __DIR__);
}
function db() {
    static $db = null;
    if ($db) return $db;
    $c = casa() . '/preventivi-dati';
    if (!is_dir($c)) mkdir($c, 0700, true);
    $db = new PDO('sqlite:' . $c . '/preventivi.sqlite', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
    $db->exec('PRAGMA journal_mode=WAL; PRAGMA busy_timeout=5000; PRAGMA foreign_keys=ON;');
    $db->exec("CREATE TABLE IF NOT EXISTS preventivi(id INTEGER PRIMARY KEY, token TEXT UNIQUE, cliente TEXT, oggetto TEXT, stato TEXT DEFAULT 'bozza', data TEXT, scade TEXT, totale REAL DEFAULT 0, dati TEXT, accettazione TEXT, aperto_il TEXT, creato TEXT, modificato TEXT);
    CREATE TABLE IF NOT EXISTS visite(id INTEGER PRIMARY KEY, preventivo INTEGER REFERENCES preventivi(id) ON DELETE CASCADE, vid TEXT, inizio TEXT, ultimo TEXT, attivo REAL DEFAULT 0, scroll INTEGER DEFAULT 0, dispositivo TEXT, browser TEXT, sezioni TEXT, eventi TEXT, UNIQUE(preventivo, vid));
    CREATE TABLE IF NOT EXISTS impostazioni(chiave TEXT PRIMARY KEY, valore TEXT);
    CREATE TABLE IF NOT EXISTS sessioni(hash TEXT PRIMARY KEY, scade INTEGER);
    CREATE TABLE IF NOT EXISTS ignorati(vid TEXT PRIMARY KEY);
    CREATE TABLE IF NOT EXISTS tentativi(chi TEXT, quando INTEGER);");
    return $db;
}
function q($sql, $p = []) { $s = db()->prepare($sql); $s->execute($p); return $s; }
function imp($k, $d = '') { $v = q('SELECT valore FROM impostazioni WHERE chiave=?', [$k])->fetchColumn(); return $v === false ? $d : $v; }
function imp_salva($k, $v) { q('INSERT INTO impostazioni VALUES(?,?) ON CONFLICT(chiave) DO UPDATE SET valore=excluded.valore', [$k, $v]); }
function adesso() { return date('Y-m-d H:i:s'); }

/* ---------- testo ---------- */
function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function titolo($s) { return preg_replace('~\*(.+?)\*~u', '<em>$1</em>', h($s)); }
function titolo_piano($s) { return str_replace('*', '', (string)$s); }
function inline($s) { return preg_replace('~\*\*(.+?)\*\*~u', '<strong>$1</strong>', h($s)); }
// righe normali = paragrafi, "- " = elenco, "## " = sottotitolo, **grassetto**
function elenco_html($v, $ic = false) {
    $et = '~^\*\*(.+?):?\*\*:?\s+(.+)$~u';
    if (count($v) > 1 && count(preg_grep($et, $v)) === count($v)) {
        $o = '<dl class="punti">';
        foreach ($v as $x) { preg_match($et, $x, $m); $o .= '<div>' . ($ic ? icona($m[1]) : '') . '<dt>' . h($m[1]) . '</dt><dd>' . inline(mb_strtoupper(mb_substr($m[2], 0, 1)) . mb_substr($m[2], 1)) . '</dd></div>'; }
        return $o . '</dl>';
    }
    $brevi = count($v) > 2 && !array_filter($v, fn($x) => mb_strlen($x) > 34);
    return '<ul' . ($brevi ? ' class="brevi"' : '') . '>' . implode('', array_map(fn($x) => '<li>' . ($ic ? icona($x) : '') . inline($x) . '</li>', $v)) . '</ul>';
}
function testo($s, $ic = false) {
    $o = ''; $li = []; $p = [];
    $chiudi = function () use (&$o, &$p, &$li, $ic) { if ($p) $o .= '<p>' . implode('<br>', $p) . '</p>'; if ($li) $o .= elenco_html($li, $ic); $p = $li = []; };
    foreach (explode("\n", str_replace("\r", '', (string)$s)) as $r) {
        $r = trim($r);
        if (preg_match('~^[-•]\s+(.*)$~u', $r, $m)) { if ($p) $chiudi(); $li[] = $m[1]; }
        elseif (strncmp($r, '## ', 3) === 0) { $chiudi(); $o .= '<h3>' . inline(substr($r, 3)) . '</h3>'; }
        elseif ($r === '') $chiudi();
        else { if ($li) $chiudi(); $p[] = inline($r); }
    }
    $chiudi(); return $o;
}
function euro($n) { $n = (float)$n; return "€\u{a0}" . number_format($n, fmod($n, 1) ? 2 : 0, ',', '.'); }
function numero($s) { // "1.500,50" oppure 1500.5
    if (is_int($s) || is_float($s)) return max(0, (float)$s);
    $s = preg_replace('~[^\d.,]~', '', (string)$s);
    if (strpos($s, ',') !== false) $s = str_replace(',', '.', str_replace('.', '', $s));
    elseif (preg_match('~^\d{1,3}(\.\d{3})+$~', $s)) $s = str_replace('.', '', $s);
    return (float)$s;
}
function giorno($d) { static $m = ['', 'gennaio', 'febbraio', 'marzo', 'aprile', 'maggio', 'giugno', 'luglio', 'agosto', 'settembre', 'ottobre', 'novembre', 'dicembre']; $t = strtotime($d); return date('j', $t) . ' ' . $m[(int)date('n', $t)] . ' ' . date('Y', $t); }
function quando($d) { if (!$d) return '–'; $t = strtotime($d); $g = date('Y-m-d', $t); $o = date('H:i', $t); if ($g === date('Y-m-d')) return "oggi, $o"; if ($g === date('Y-m-d', strtotime('-1 day'))) return "ieri, $o"; return date('d/m/Y', $t) . ", $o"; }
function durata($s) { if ($s > 0 && $s < 1) return 'meno di 1 s'; $s = (int)round($s); return $s < 60 ? $s . ' s' : intdiv($s, 60) . ' min' . ($s % 60 ? ' ' . $s % 60 . ' s' : ''); }

/* ---------- preventivo ---------- */
function pulisci($in) {
    $t = fn($v, $n) => mb_substr(trim(str_replace("\0", '', is_scalar($v) ? (string)$v : '')), 0, $n);
    $d = ['sezioni' => [], 'voci' => []];
    foreach (['intro' => 4000, 'nota_prezzi' => 1000, 'causale' => 200, 'termini' => 6000, 'pagamento' => 3000] as $k => $n) $d[$k] = $t($in[$k] ?? '', $n);
    $d['acconto'] = max(0, min(100, (int)($in['acconto'] ?? 50)));
    $d['saldo_giorni'] = max(0, min(365, (int)($in['saldo_giorni'] ?? 0))); // 0 = a fine lavori
    foreach (array_slice((array)($in['sezioni'] ?? []), 0, 30) as $s) if ($t($s['titolo'] ?? '', 200) !== '') $d['sezioni'][] = ['titolo' => $t($s['titolo'], 200), 'testo' => $t($s['testo'] ?? '', 8000)];
    foreach (array_slice((array)($in['voci'] ?? []), 0, 40) as $v) if ($t($v['nome'] ?? '', 200) !== '') $d['voci'][] = ['nome' => $t($v['nome'], 200), 'testo' => $t($v['testo'] ?? '', 5000), 'prezzo' => numero($v['prezzo'] ?? 0), 'omaggio' => !empty($v['omaggio']), 'annuale' => !empty($v['annuale'])];
    return $d;
}
// il totale comprende il primo anno dei servizi annuali; canone() è quanto si paga dal secondo anno
function totale($d) { return array_sum(array_map(fn($v) => $v['omaggio'] ? 0 : $v['prezzo'], $d['voci'])); }
function annuali($d) { $n = array_values(array_map(fn($v) => mb_strtolower(mb_substr($v['nome'], 0, 1)) . mb_substr($v['nome'], 1), array_filter($d['voci'], fn($v) => !$v['omaggio'] && !empty($v['annuale']) && $v['prezzo'] > 0))); $u = array_pop($n); return $n ? implode(', ', $n) . ' e ' . $u : (string)$u; }
function canone($d) { return array_sum(array_map(fn($v) => !$v['omaggio'] && !empty($v['annuale']) ? $v['prezzo'] : 0, $d['voci'])); }
function crea_o_salva($in, $id = 0) {
    $d = pulisci($in); $data = preg_match('~^\d{4}-\d\d-\d\d$~', $in['data'] ?? '') ? $in['data'] : date('Y-m-d');
    $scade = preg_match('~^\d{4}-\d\d-\d\d$~', $in['scade'] ?? '') ? $in['scade'] : date('Y-m-d', strtotime("$data +15 days"));
    $c = mb_substr(trim((string)($in['cliente'] ?? '')), 0, 160) ?: 'Senza nome'; $o = mb_substr(trim((string)($in['oggetto'] ?? '')), 0, 240) ?: 'Preventivo';
    $v = [$c, $o, $data, $scade, totale($d), json_encode($d, JSON_UNESCAPED_UNICODE), adesso()];
    if ($id) { q("UPDATE preventivi SET cliente=?,oggetto=?,data=?,scade=?,totale=?,dati=?,modificato=? WHERE id=? AND stato!='accettato'", [...$v, $id]); return $id; }
    q('INSERT INTO preventivi(cliente,oggetto,data,scade,totale,dati,modificato,token,creato) VALUES(?,?,?,?,?,?,?,?,?)', [...$v, bin2hex(random_bytes(8)), adesso()]);
    return (int)db()->lastInsertId();
}
// il preventivo in dati, per il CRM: solo ciò che il cliente vede già nella pagina; non conta come visita
function dati_crm($p) {
    $d = json_decode($p['dati'], true); $ac = $d['acconto'] > 0 && $d['acconto'] < 100 ? round($p['totale'] * $d['acconto'] / 100, 2) : 0;
    $piano = fn($s) => trim(preg_replace('~\*\*(.+?)\*\*~u', '$1', $s));
    $att = [];
    foreach ($d['sezioni'] as $s) { $v = []; foreach (explode("\n", $s['testo']) as $r) if (trim($r) !== '') $v[] = $piano(preg_replace('~^\s*[-•]\s+~u', '', $r)); $att[] = ['titolo' => titolo_piano($s['titolo']), 'voci' => $v]; }
    return ['numero' => sprintf('%03d', $p['id']) . '/' . substr($p['data'], 0, 4), 'cliente' => $p['cliente'], 'titolo' => titolo_piano($p['oggetto']), 'stato' => scaduto($p) ? 'scaduto' : $p['stato'],
        'data' => $p['data'], 'valido_fino_al' => $p['scade'], 'accettato_il' => $p['accettazione'] ? json_decode($p['accettazione'], true)['quando'] : null, 'valuta' => 'EUR', 'totale' => (float)$p['totale'],
        'acconto' => (float)$ac, 'saldo' => round($p['totale'] - $ac, 2), 'saldo_entro_giorni' => ($d['saldo_giorni'] ?? 0) ?: null, 'canone_annuale_dal_secondo_anno' => (float)canone($d),
        'voci' => array_map(fn($v) => ['nome' => $v['nome'], 'descrizione' => $piano($v['testo']), 'prezzo' => $v['omaggio'] ? 0.0 : ($v['prezzo'] > 0 ? (float)$v['prezzo'] : null), 'tipo' => $v['omaggio'] ? 'omaggio' : ($v['prezzo'] > 0 ? 'prezzo' : 'da_quotare'), 'annuale' => !empty($v['annuale'])], $d['voci']),
        'attivita' => $att, 'link' => indirizzo($p)];
}
function slug($s) { $s = strtr(mb_strtolower($s), ['à' => 'a', 'è' => 'e', 'é' => 'e', 'ì' => 'i', 'ò' => 'o', 'ù' => 'u']); return trim(preg_replace('~[^a-z0-9]+~', '-', $s), '-') ?: 'preventivo'; }
function indirizzo($p) { return base() . '/' . slug($p['cliente']) . '-' . $p['token']; }
function base() { return PHP_SAPI === 'cli' ? 'https://preventivi.fabiofregoni.com' : (https() ? 'https' : 'http') . '://' . preg_replace('~[^a-z0-9.:-]~i', '', $_SERVER['HTTP_HOST'] ?? 'preventivi.fabiofregoni.com'); }
function https() { return ($_SERVER['HTTPS'] ?? '') === 'on' || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https'; }
function impronta($p) { return hash('sha256', $p['cliente'] . $p['oggetto'] . $p['data'] . $p['scade'] . $p['totale'] . $p['dati']); }
function scaduto($p) { return $p['stato'] === 'pubblicato' && $p['scade'] < date('Y-m-d'); }
// nomi delle parti tracciate, nell'ordine della pagina
function parti($p) {
    $d = json_decode($p['dati'], true); $o = ['Apertura'];
    foreach ($d['voci'] as $v) $o[] = 'Voce: ' . $v['nome'];
    $o[] = 'Totale'; $o[] = 'Pagamento'; if ($d['termini'] !== '') $o[] = 'Condizioni';
    foreach ($d['sezioni'] as $s) $o[] = titolo_piano($s['titolo']);
    $o[] = 'Accettazione';
    return array_values(array_unique($o));
}
function statistiche($p) {
    $vis = q('SELECT * FROM visite WHERE preventivo=? ORDER BY inizio DESC', [$p['id']])->fetchAll();
    $per = []; foreach (parti($p) as $n) $per[$n] = ['tempo' => 0, 'viste' => 0];
    foreach ($vis as &$v) { $v['sezioni'] = json_decode($v['sezioni'], true) ?: []; $v['eventi'] = json_decode($v['eventi'], true) ?: [];
        foreach ($v['sezioni'] as $n => $s) { $per[$n] ??= ['tempo' => 0, 'viste' => 0]; $per[$n]['tempo'] += $s; if ($s >= 1) $per[$n]['viste']++; } }
    unset($v);
    return ['visite' => $vis, 'parti' => $per, 'tempo' => array_sum(array_column($vis, 'attivo')), 'scroll' => $vis ? max(array_column($vis, 'scroll')) : 0, 'max' => max(1, ...array_values(array_column($per, 'tempo')))];
}

/* ---------- accesso ---------- */
function sessione() { $c = $_COOKIE['ffp'] ?? ''; static $r = null; if ($r !== null) return $r; return $r = ($c !== '' && is_string($c) && q('SELECT 1 FROM sessioni WHERE hash=? AND scade>?', [hash('sha256', $c), time()])->fetchColumn()) ? $c : ''; }
function entra() {
    $t = bin2hex(random_bytes(32)); q('DELETE FROM sessioni WHERE scade<?', [time()]); q('INSERT INTO sessioni VALUES(?,?)', [hash('sha256', $t), time() + 90 * 86400]);
    setcookie('ffp', $t, ['expires' => time() + 90 * 86400, 'path' => '/', 'secure' => https(), 'httponly' => true, 'samesite' => 'Lax']);
}
function csrf() { return hash_hmac('sha256', 'csrf', sessione()); }
function verifica_csrf() { if (!sessione() || !hash_equals(csrf(), (string)($_POST['csrf'] ?? ''))) { http_response_code(403); exit('Sessione scaduta: ricarica la pagina.'); } }
function troppi($tipo, $max, $sec) { $chi = $tipo . ':' . hash('sha256', $_SERVER['REMOTE_ADDR'] ?? ''); q('DELETE FROM tentativi WHERE quando<?', [time() - 3600]); return q('SELECT COUNT(*) FROM tentativi WHERE chi=? AND quando>?', [$chi, time() - $sec])->fetchColumn() >= $max; }
function segna($tipo) { q('INSERT INTO tentativi VALUES(?,?)', [$tipo . ':' . hash('sha256', $_SERVER['REMOTE_ADDR'] ?? ''), time()]); }

/* ---------- avvisi via email: usa la stessa casella automatica dei moduli del sito ---------- */
function avvisa($oggetto, $testo) {
    $a = imp('email_avvisi'); if (!$a || getenv('FF_CASA')) return false;
    $f = casa() . '/public_html/ff-sito/posta-lib.php'; if (!is_file($f)) return false;
    require_once $f; return ff_invia_email('report@fabiofregoni.com', $a, $oggetto, $testo);
}
