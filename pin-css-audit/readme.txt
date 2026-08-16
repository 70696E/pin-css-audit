=== PIN CSS & Gutenberg Audit ===
Contributors: pin
Tags: css, gutenberg, diagnostics, elementor, generatepress
Requires at least: 6.3
Tested up to: 7.0
Requires PHP: 8.0
Stable tag: 0.1.6
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Diagnostica didattica e read-only della coerenza CSS fra frontend, editor Gutenberg, temi e plugin.

== Description ==

PIN CSS & Gutenberg Audit raccoglie due tipi di evidenze:

* dati server WordPress: handle registrati, accodati e stampati, inline CSS, tema, theme.json, Global Styles e blocchi;
* dati runtime browser: fogli realmente presenti, accessibilità CSSOM e valori calcolati su elementi campione.

Include moduli iniziali per GeneratePress/GenerateBlocks, Elementor/Elementor Pro, WooCommerce e Tutor LMS/Pro.

Il plugin non modifica, deregistra o riscrive CSS. Le indicazioni sono ipotesi diagnostiche da verificare su più contesti.

La sezione Gutenberg mostra sia le dichiarazioni PHP `add_theme_support()` sia i valori effettivi delle Global Settings. L'esploratore `wp_get_global_stylesheet()` separa variabili, preset, stili e risultato completo: il CSS può essere copiato o scaricato, ma non viene mai applicato alla pagina.

== Installation ==

1. Copiare la cartella `pin-css-audit` in `wp-content/plugins/`.
2. Attivare il plugin da WordPress.
3. Aprire `PIN Tools > CSS & Gutenberg Audit`.
4. Da amministratore, usare la Admin Bar o aggiungere `?pin-css-audit=1` all'URL.

Il loader MU è opzionale e può essere installato dalla scheda Impostazioni. Se il filesystem WordPress non è scrivibile, il plugin non forza l'operazione.

In alternativa, copiare manualmente `mu-loader/pin-css-audit-loader.php` in `wp-content/mu-plugins/`. Il percorso presuppone che la cartella del plugin mantenga il nome `pin-css-audit`.

== Accesso guest ==

L'accesso guest è disabilitato per impostazione predefinita. Quando abilitato richiede una parola chiave salvata come hash. Se è configurata una whitelist, anche `REMOTE_ADDR` deve corrispondere a un IP esatto.

Esempio: `https://example.test/pagina/?pin-css-audit=PAROLA_CHIAVE`

Per compatibilità viene accettata anche la forma precedente `?pin_css_audit=PAROLA_CHIAVE`.

Le pagine di audit inviano header no-cache, no-referrer e noindex. La parola chiave può comunque comparire nei log del server; usarla solo temporaneamente.

== Esportazioni ==

Le tabelle del pannello possono essere scaricate in CSV o JSON. Il report JSON completo contiene anche i dati runtime raccolti dal browser. I CSV neutralizzano celle che potrebbero essere interpretate come formule da un foglio elettronico.

La scheda `Confronta report` legge localmente un JSON frontend e un JSON editor e mostra differenze fra fogli, variabili CSS e valori calcolati. I file non vengono caricati sul server.

== Estensione con moduli ==

Un plugin del sito può registrare un modulo implementando `PIN\CssAudit\Module_Interface` e collegandosi a `pin_css_audit_register_modules`:

`add_action( 'pin_css_audit_register_modules', function ( $registry ) { $registry->register( new Mio_Modulo() ); } );`

== Limiti noti ==

* CSSOM non permette di leggere le regole di fogli cross-origin senza CORS; il foglio viene comunque elencato.
* Editor e frontend hanno markup e wrapper differenti: i valori calcolati sono indizi, non una prova automatica di equivalenza.
* La scansione Elementor identifica metadati e template; non stabilisce da sola se un asset possa essere rimosso.

== Changelog ==

= 0.1.6 =
* Aggiunge `Copia JSON` e `Copia TSV` a tutte le tabelle del report e dell’amministrazione.
* Il TSV è ottimizzato per fogli elettronici e neutralizza le celle interpretabili come formule.
* Il JSON conserva intestazioni e valori ed è adatto a essere incollato in una chat AI.

= 0.1.5 =
* Aggiunge il toggle originale/leggibile per ogni output di wp_get_global_stylesheet().
* Mantiene intatto il CSS originale e formatta soltanto la copia visualizzata nel browser.
* Copia e download usano la versione correntemente visualizzata; i download leggibili hanno suffisso `-leggibile`.

= 0.1.4 =
* Ripristina gli asset esterni come modalità predefinita e mantiene la modalità inline selezionabile.
* Aggiunge una tabella didattica dei supporti Gutenberg con valori PHP ed effettivi.
* Aggiunge un esploratore del CSS di wp_get_global_stylesheet() con copia e download, senza iniezione.
* Aggiunge inventario dei template parent/child e dettagli versione/media agli handle CSS.

= 0.1.3 =
* Carica CSS e JavaScript del report inline dal filesystem locale solo durante l’audit.
* Elimina la dipendenza dall’URL pubblico della cartella plugin e i relativi errori 404.
* Carica inline anche gli asset delle pagine PIN Tools.

= 0.1.2 =
* Stampa di sicurezza degli asset se tema o ottimizzatore non li hanno emessi negli hook standard.
* Stile critico inline resistente alle regole globali del tema.
* Fallback JavaScript per apertura e chiusura del report quando audit.js viene rimosso, ritardato o bloccato.
* Spostamento del pannello sotto body per evitare contenitori trasformati o clipping del tema.

= 0.1.1 =
* Accetta il parametro sia come `pin-css-audit` sia come `pin_css_audit`.
* Aggiunge stato del salvataggio e diagnostica dell'IP visto da WordPress.
* Rende identico il confronto della parola chiave salvata e ricevuta nell'URL.

= 0.1.0 =
* Primo MVP modulare.
