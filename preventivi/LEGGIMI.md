# preventivi.fabiofregoni.com
PHP + SQLite, senza dipendenze. Su Hostinger sta in `public_html/preventivi`; i dati in `preventivi-dati/`, fuori dalla cartella pubblica.
- `/pannello`: elenco, editor, dati di lettura. `/<cliente>-<codice>`: pagina del cliente.
- `php cli.php attiva` crea il link usa e getta per scegliere (o cambiare) la password; `sito < file.json` crea un preventivo dal pacchetto sito (campi in `modelli.php`), `crea < file.json` una bozza libera; `dati ID` stampa le statistiche.
- Per il CRM: aggiungendo `/dati.json` al link di un preventivo pubblicato si ottengono cliente, importi, voci, attività e stato. Non conta come visita. Le bozze rispondono 404.
- "Saldo entro giorni" (pannello, campo `saldo_giorni`): 0 = saldo a fine lavori; con 30 il riquadro dice "Alla consegna o a 30 giorni". Il testo sul pagamento va scritto coerente.
- Questo repository è pubblico: niente dati di clienti, IBAN o password qui dentro.
