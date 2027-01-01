<?php
// Testi di partenza, presi dai preventivi che Fabio usava su Notion.
if (!defined('FF')) { http_response_code(404); exit; }
const TERMINI = "L'accettazione in fondo a questa pagina vale come conferma degli importi e delle condizioni per i servizi elencati.\n\n**Validità.** Trascorsa la data di scadenza, disponibilità e condizioni economiche potranno essere riconsiderate.";
const NOTA = 'I prezzi indicati sono finali e non soggetti a IVA o altri costi aggiuntivi.';
function modelli() {
    $b = ['cliente' => '', 'oggetto' => '', 'intro' => '', 'sezioni' => [], 'voci' => [], 'nota_prezzi' => NOTA, 'acconto' => 50, 'pagamento' => 'Tramite bonifico bancario.', 'causale' => '', 'termini' => TERMINI];
    return [
        'grafica' => ['nome' => 'Materiali grafici'] + array_merge($b, [
            'oggetto' => 'I tuoi *materiali grafici*',
            'intro' => 'Il preventivo comprende progettazione e realizzazione dei materiali richiesti: analisi del brief, ricerca visiva coerente con il brand, impaginazione, scelta tipografica, immagini e consegna dei file nei formati richiesti.',
            'sezioni' => [['titolo' => 'Tempi e *consegna*', 'testo' => "- 2 cicli di revisioni inclusi.\n- Consegna in PDF per la stampa e PDF per il digitale."]],
            'voci' => [
                ['nome' => 'Presentazione aziendale', 'testo' => "**Formato:** A4 orizzontale\n**Utilizzo:** digitale e cartaceo\n\n- Progettazione del layout (griglia, tipografia, colori)\n- Integrazione di loghi, icone e immagini", 'prezzo' => 0, 'omaggio' => false],
                ['nome' => 'Carta intestata', 'testo' => 'Modello Word modificabile, coordinato con gli altri materiali.', 'prezzo' => 0, 'omaggio' => true]],
        ]),
        'etichette' => ['nome' => 'Etichette prodotto'] + array_merge($b, [
            'oggetto' => 'Etichette per *nome marchio*',
            'intro' => "Questo preventivo riguarda la grafica delle etichette da stampare sulle scatole dei prodotti **NOME MARCHIO**.\n\nIl prezzo è per prodotto e comprende l'adattamento ai suoi formati, fino a 3.",
            'sezioni' => [
                ['titolo' => "Progettazione *grafica*", 'testo' => "- **Grafica dell'etichetta:** composizione su misura, coerente con il marchio.\n- **Impaginazione su fustella:** testi, loghi, codici e simboli inseriti nella fustella fornita.\n- **Linea coordinata:** le etichette si riconoscono come parte della stessa famiglia.\n- **Declinazione nei formati:** fino a 3 formati per ogni prodotto."],
                ['titolo' => "File per la *stampa*", 'testo' => "- **PDF per la stampa:** con abbondanze, tracciato della fustella e colori corretti.\n- **Anteprima digitale:** immagine dell'etichetta da approvare prima della stampa."],
                ['titolo' => "Cosa *serve*", 'testo' => "- **Fustelle:** i tracciati di ogni formato, forniti dallo stampatore.\n- **Testi definitivi:** ingredienti, avvertenze e diciture di legge, già verificati dal cliente.\n- **Marchio e immagini:** logo vettoriale e foto in alta risoluzione."],
                ['titolo' => "Tempi e *modalità*", 'testo' => "- 2 cicli di revisioni inclusi per ogni prodotto.\n- La stampa non è compresa.\n- I formati oltre il terzo e le modifiche dopo l'approvazione si quotano a parte.\n- Ogni nuovo prodotto della stessa linea: € 250, alle stesse condizioni."],
            ],
            'voci' => [
                ['nome' => "Etichetta prodotto 1", 'testo' => "Grafica e declinazione fino a 3 formati.", 'prezzo' => 250, 'omaggio' => false],
                ['nome' => "Etichetta prodotto 2", 'testo' => "Grafica e declinazione fino a 3 formati.", 'prezzo' => 250, 'omaggio' => false],
            ],
            'pagamento' => "Tramite bonifico bancario. L'acconto si versa alla conferma dell'incarico, il saldo a lavoro concluso, prima della consegna dei file per la stampa.", 'causale' => 'Etichette nome marchio',
        ]),
        'vuoto' => ['nome' => 'Vuoto'] + $b,
    ];
}

/* ---------- Pacchetto sito web: base IdeaCamino (accettato a ottobre 2026), siti sviluppati in codice ---------- */
const SITO_BASE = 1500; // prezzo minimo deciso da Fabio, 01/01/2027
const SITO_GIORNI = 45;
// prezzi presi dai preventivi passati; null = da decidere ogni volta
function extra_sito() {
    return [
        'hosting' => ['nome' => 'Hosting', 'prezzo' => 150, 'annuale' => true, 'testo' => 'Spazio web su cui ospitare il sito.'],
        'assistenza' => ['nome' => 'Assistenza continuativa', 'prezzo' => 500, 'annuale' => true, 'testo' => "- **Aggiornamenti tecnici:** controllo costante di sicurezza, compatibilità e prestazioni.\n- **Controllo grafico:** verifica ogni tre mesi di layout, immagini e resa su telefono e tablet, con le correzioni necessarie.\n- **Supporto via email:** risposta entro 48 ore lavorative per piccoli aggiustamenti e richieste non urgenti."],
        'blog' => ['nome' => 'Area blog', 'prezzo' => null, 'annuale' => false, 'testo' => 'Pagina elenco e pagina articolo, per pubblicare contenuti e farsi trovare su Google.'],
        'testi' => ['nome' => 'Revisione dei testi', 'prezzo' => null, 'annuale' => false, 'testo' => 'Revisione dei contenuti forniti, per renderli chiari, informativi e convincenti.'],
        'linkedin' => ['nome' => 'Template LinkedIn', 'prezzo' => 300, 'annuale' => false, 'testo' => 'Tre template Canva coordinati con il sito: post singolo, carosello e citazione.'],
    ];
}
// $f: cliente, sito, tipo (nuovo|restyling), prezzo, giorni, pagine, extra[chiave]=prezzo
function pacchetto_sito($f) {
    $s = fn($k, $d = '') => trim(is_scalar($f[$k] ?? null) ? (string)$f[$k] : '') ?: $d;
    $re = $s('tipo') === 'restyling'; $nome = str_replace('*', '', $s('sito', $s('cliente'))); $ex = is_array($f['extra'] ?? null) ? $f['extra'] : [];
    $giorni = max(1, min(365, (int)$s('giorni', SITO_GIORNI)));
    $sez = [
        ['titolo' => 'Analisi e *strategia*', 'testo' => ($re ? "- **Analisi del sito attuale:** criticità e punti di forza da cui partire.\n" : '') . "- **Analisi della concorrenza:** studio dei competitor per individuare le soluzioni migliori e differenziarsi.\n- **Definizione degli obiettivi:** cosa deve portare il sito (contatti, vendite, immagine).\n- **Pubblico di riferimento:** chi visita il sito, cosa cerca e come guidarlo."],
        ['titolo' => 'Progettazione *grafica*', 'testo' => "- **Bozze e prototipi:** la struttura del sito si vede e si approva prima dello sviluppo.\n- **Esperienza utente (UX):** navigazione intuitiva, che accompagna il visitatore all'azione.\n- **Interfaccia (UI):** grafica moderna e su misura, coerente con il brand.\n- **Accessibilità e usabilità:** controlli perché il sito sia navigabile da tutti."],
        ['titolo' => 'Sviluppo *su misura*', 'testo' => "- **Codice dedicato:** il sito è sviluppato in codice, senza temi preconfezionati e senza plugin da aggiornare.\n- **Velocità di caricamento:** struttura leggera e immagini ottimizzate.\n- **Telefono e tablet:** ogni pagina è adattata a tutti i dispositivi."],
        ['titolo' => 'SEO e *motori di ricerca*', 'testo' => "- **SEO on-page:** titoli, meta description, immagini e contenuti ottimizzati.\n- **Indirizzi delle pagine:** URL chiari e leggibili.\n- **Core Web Vitals:** interventi per migliorare i punteggi di Google PageSpeed.\n- **Link interni:** una gerarchia logica che facilita l'indicizzazione.\n- **SEO tecnica:** dati strutturati, sitemap XML e robots.txt.\n- **Citazioni nelle risposte AI:** contenuti che ChatGPT, Gemini e Perplexity possono leggere e citare."],
        ['titolo' => 'Test e *messa online*', 'testo' => "- **Browser:** verifica su Chrome, Firefox, Safari ed Edge.\n- **Dispositivi:** controllo su telefono, tablet e computer.\n- **Correzioni:** risoluzione dei problemi prima della pubblicazione.\n- **Backup:** copia completa prima della messa online."],
        ['titolo' => 'Tempi e *modalità*', 'testo' => "- Consegna entro $giorni giorni lavorativi dall'avvio del progetto e dalla ricezione di tutti i materiali.\n- 2 cicli di revisioni inclusi.\n- " . (isset($ex['hosting']) ? 'Dominio' : 'Dominio, hosting') . " ed eventuali servizi o licenze a pagamento di terzi sono a parte e intestati al cliente.\n- " . (isset($ex['assistenza']) ? "Le modifiche dopo la consegna sono seguite con l'assistenza continuativa; i lavori più ampi si quotano a parte." : 'Le modifiche dopo la consegna si quotano a parte.')],
    ];
    if ($s('pagine') !== '') array_splice($sez, 1, 0, [['titolo' => 'Le pagine del *sito*', 'testo' => implode("\n", array_map(fn($r) => '- ' . ltrim(trim($r), '-• '), array_filter(preg_split('~[\n,]+~', $s('pagine')), fn($r) => trim($r) !== '')))]]);
    $voci = [['nome' => ($re ? 'Restyling' : 'Realizzazione') . ' sito web', 'testo' => "Tutte le attività elencate, dall'analisi iniziale alla messa online.", 'prezzo' => $s('prezzo', SITO_BASE), 'omaggio' => false]];
    foreach (extra_sito() as $k => $e) if (isset($ex[$k])) $voci[] = ['nome' => $e['nome'], 'testo' => $e['testo'], 'prezzo' => is_scalar($ex[$k]) ? $ex[$k] : 0, 'annuale' => $e['annuale']];
    return ['cliente' => $s('cliente'), 'oggetto' => ($re ? 'Nuova immagine per ' : 'Sito web per ') . "*$nome*",
        'intro' => ($re ? "Questa pagina illustra nel dettaglio le attività per il restyling del sito web **$nome**." : "Questa pagina illustra nel dettaglio le attività per la creazione del sito web **$nome**.") . "\n\nL'obiettivo è una soluzione grafica curata, veloce e ottimizzata per tutti i dispositivi, con una resa professionale e coerente.",
        'sezioni' => $sez, 'voci' => $voci, 'nota_prezzi' => NOTA, 'acconto' => 50, 'pagamento' => "Tramite bonifico bancario. L'acconto si versa alla conferma dell'incarico, il saldo a lavoro concluso, prima della messa online.", 'causale' => ($re ? 'Restyling' : 'Sviluppo') . " sito $nome", 'termini' => TERMINI];
}
