# Roadmap ragionata

## Registro decisioni CSS

Passo successivo suggerito: consentire di annotare un handle come:

- da conservare;
- da indagare;
- candidato alla rimozione;
- verificato come non necessario in specifici contesti.

L'annotazione non deve ancora eseguire `wp_dequeue_style()` o `wp_deregister_style()`.

## Motore di esclusione separato

Una futura funzione di esclusione dovrebbe essere un modulo separato, disabilitato per default, con:

- modalità dry-run che mostra cosa sarebbe escluso;
- regole per handle esatto o sorgente, senza espressioni arbitrarie inserite nell'URL;
- condizioni esplicite per frontend, editor, tipo di contenuto e route;
- controllo delle dipendenze inverse;
- registro delle decisioni e motivazione umana;
- rollback immediato;
- blocco automatico sulle schermate di login e amministrazione salvo regole dedicate;
- test su una matrice di URL prima dell'attivazione effettiva.

Gli asset “non in elenco” possono essere descritti tramite pattern di sorgente, ma solo dopo essere stati osservati nel DOM/CSSOM e associati a un contesto riproducibile.

## Snapshot di migrazione

Per Edumodo → GeneratePress è utile aggiungere collezioni nominate di report:

1. baseline con Edumodo child;
2. GeneratePress in staging;
3. GeneratePress dopo rimozione dei template Elementor;
4. controllo finale sulle route WooCommerce e Tutor LMS.

Lo snapshot dovrebbe conservare dati strutturati, non HTML della pagina, e permettere una cancellazione esplicita.

## Moduli futuri

- Edumodo/Thim Core: classi residue, shortcode e asset del tema precedente;
- font: origini, preload, varianti duplicate e fallback;
- specificità: selettori prevalenti su un elemento scelto dall'utente;
- coverage assistita: selettori non corrispondenti nella pagina, presentati come candidati e non come “CSS inutilizzato” certo;
- matrice URL: esecuzione assistita su corso, lezione, shop, prodotto, checkout, account e pagine standard.

