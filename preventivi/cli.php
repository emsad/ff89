<?php
// Solo da terminale. php cli.php attiva | crea < file.json | imposta CHIAVE VALORE | elenco | dati ID
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
define('FF', 1); require __DIR__ . '/lib.php';
switch ($argv[1] ?? '') {
    case 'attiva': $t = bin2hex(random_bytes(24)); imp_salva('attiva_hash', hash('sha256', $t)); imp_salva('attiva_scade', time() + 7 * 86400); echo base() . "/pannello/attiva/$t\n"; break;
    case 'crea': $j = json_decode(stream_get_contents(STDIN), true); if (!is_array($j)) { fwrite(STDERR, "JSON non valido\n"); exit(1); } $id = crea_o_salva($j); echo base() . "/pannello/$id\n"; break;
    case 'sito': require __DIR__ . '/modelli.php'; $j = json_decode(stream_get_contents(STDIN), true); if (empty($j['cliente'])) { fwrite(STDERR, "manca cliente\n"); exit(1); } echo base() . '/pannello/' . crea_o_salva(pacchetto_sito($j)) . "\n"; break;
    case 'imposta': if (!in_array($argv[2] ?? '', ['iban', 'beneficiario', 'email_avvisi'], true)) exit("chiave non ammessa\n"); imp_salva($argv[2], $argv[3] ?? ''); echo "ok\n"; break;
    case 'elenco': foreach (q('SELECT id,cliente,oggetto,stato,totale,aperto_il FROM preventivi ORDER BY id') as $r) echo implode(' | ', $r) . "\n"; break;
    case 'dati': $p = q('SELECT * FROM preventivi WHERE id=?', [$argv[2] ?? 0])->fetch(); echo json_encode($p ? statistiche($p) : null, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . "\n"; break;
    default: echo "attiva | crea | sito | imposta | elenco | dati ID\n";
}
