<?php
define('FF', 1);
require __DIR__ . '/lib.php';
header('X-Robots-Tag: noindex, nofollow, noarchive');
header('Cache-Control: no-store, private');
header('Referrer-Policy: no-referrer');
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'none'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; font-src 'self'; script-src 'self'; connect-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");
if (https()) header('Strict-Transport-Security: max-age=31536000');
$via = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/');
$post = $_SERVER['REQUEST_METHOD'] === 'POST';
if ($via === '/robots.txt') { header('Content-Type: text/plain'); exit("User-agent: *\nDisallow: /\n"); }
if ($via === '/') { header('Location: /pannello'); exit; }
if (preg_match('~^/pannello(/.*)?$~', $via, $m)) { require __DIR__ . '/pannello.php'; exit; }
require __DIR__ . '/pubblica.php';
if (preg_match('~^/[a-z0-9-]*?-?([a-f0-9]{16})(/lettura|/accetta|/dati\.json)?/?$~', $via, $m)) {
    $p = q('SELECT * FROM preventivi WHERE token=?', [$m[1]])->fetch();
    $visibile = $p && (in_array($p['stato'], ['pubblicato', 'accettato'], true) || (sessione() && $p['stato'] !== null));
    if ($visibile) {
        $az = $m[2] ?? '';
        if ($az === '/lettura' && $post) { registra($p); exit; }
        if ($az === '/accetta' && $post) { accetta($p); exit; }
        if ($az === '/dati.json') { header('Content-Type: application/json; charset=utf-8'); echo json_encode(dati_crm($p), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT); exit; }
        if ($az === '') { pagina($p); exit; }
    }
}
http_response_code(404);
testata('Pagina non trovata'); echo '<main class="vuoto"><h1>Questo preventivo <em>non è disponibile</em></h1><p>Il link potrebbe essere incompleto o non più attivo. Scrivimi a <a href="mailto:info@fabiofregoni.com">info@fabiofregoni.com</a>.</p></main></body></html>';
