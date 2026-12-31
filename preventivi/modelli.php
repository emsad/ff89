<?php
// Testi di partenza, presi dai preventivi che Fabio usava su Notion.
if (!defined('FF')) { http_response_code(404); exit; }
const TERMINI = "L'accettazione in fondo a questa pagina vale come conferma degli importi e delle condizioni per i servizi elencati.\n\n**Validità.** Trascorsa la data di scadenza, disponibilità e condizioni economiche potranno essere riconsiderate.";
const NOTA = 'I prezzi indicati sono finali e non soggetti a IVA o altri costi aggiuntivi.';
function modelli() {
    $b = ['cliente' => '', 'oggetto' => '', 'intro' => '', 'sezioni' => [], 'voci' => [], 'nota_prezzi' => NOTA, 'acconto' => 50, 'pagamento' => 'Tramite bonifico bancario.', 'causale' => '', 'termini' => TERMINI];
    return [
        'sito' => ['nome' => 'Sito web'] + array_merge($b, [
            'oggetto' => 'Il tuo nuovo *sito web*',
            'intro' => "In questa pagina trovi nel dettaglio le attività per la creazione del sito web.\n\nL'obiettivo è una soluzione grafica curata, facile da gestire e ottimizzata per tutti i dispositivi, con una resa professionale e coerente.",
            'sezioni' => [
                ['titolo' => 'Analisi e *strategia*', 'testo' => "- **Analisi della concorrenza:** studio dei competitor per differenziarsi.\n- **Definizione degli obiettivi:** cosa deve portare il sito (contatti, vendite, immagine).\n- **Pubblico:** a chi parla il sito e cosa cerca chi lo visita."],
                ['titolo' => 'Progettazione e *grafica*', 'testo' => "- **Bozze:** prototipi visivi per vedere la struttura prima dello sviluppo.\n- **Esperienza utente:** navigazione semplice e intuitiva.\n- **Interfaccia:** grafica moderna, coerente con il brand.\n- **Accessibilità:** il sito deve essere usabile da tutti."],
                ['titolo' => 'Prestazioni e *SEO*', 'testo' => "- **Velocità:** immagini e codice ottimizzati, controllo dei Core Web Vitals.\n- **Dispositivi:** adattamento a telefono e tablet.\n- **SEO on-page:** titoli, descrizioni, indirizzi, immagini e contenuti.\n- **SEO tecnica:** dati strutturati, sitemap, robots.txt e link interni."],
                ['titolo' => 'Test e *messa online*', 'testo' => "- Prove su Chrome, Firefox, Safari ed Edge.\n- Controllo su telefono, tablet e computer.\n- Correzione dei problemi e backup completo prima della pubblicazione."],
                ['titolo' => 'Tempi e *modalità*', 'testo' => "- Consegna entro 30 giorni lavorativi dall'avvio e dalla ricezione di tutti i materiali.\n- 2 cicli di revisioni inclusi.\n- Eventuali licenze premium sono da quotare a parte e intestate al cliente."],
            ],
            'voci' => [['nome' => 'Realizzazione sito web', 'testo' => "Tutte le attività elencate, dall'analisi iniziale alla messa online.", 'prezzo' => 0, 'omaggio' => false]],
        ]),
        'grafica' => ['nome' => 'Materiali grafici'] + array_merge($b, [
            'oggetto' => 'I tuoi *materiali grafici*',
            'intro' => 'Il preventivo comprende progettazione e realizzazione dei materiali richiesti: analisi del brief, ricerca visiva coerente con il brand, impaginazione, scelta tipografica, immagini e consegna dei file nei formati richiesti.',
            'sezioni' => [['titolo' => 'Tempi e *consegna*', 'testo' => "- 2 cicli di revisioni inclusi.\n- Consegna in PDF per la stampa e PDF per il digitale."]],
            'voci' => [
                ['nome' => 'Presentazione aziendale', 'testo' => "**Formato:** A4 orizzontale\n**Utilizzo:** digitale e cartaceo\n\n- Progettazione del layout (griglia, tipografia, colori)\n- Integrazione di loghi, icone e immagini", 'prezzo' => 0, 'omaggio' => false],
                ['nome' => 'Carta intestata', 'testo' => 'Modello Word modificabile, coordinato con gli altri materiali.', 'prezzo' => 0, 'omaggio' => true]],
        ]),
        'vuoto' => ['nome' => 'Vuoto'] + $b,
    ];
}
