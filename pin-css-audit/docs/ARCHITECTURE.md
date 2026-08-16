# Architettura

## Flusso di un audit

1. `Access` autorizza il trigger canonico `pin-css-audit` e mantiene compatibilità con `pin_css_audit`.
2. `Audit_Controller` impedisce cache, indicizzazione e referrer. Gli asset usano normalmente file esterni; la modalità inline, selezionabile nelle impostazioni, legge gli stessi file dal filesystem quando il mapping URL della cartella plugin non è affidabile.
3. `Collector` fotografa tema, Global Styles, handle `WP_Styles`, blocchi e moduli.
4. `Findings` traduce alcuni dati in osservazioni didattiche. Le regole non eseguono interventi.
5. `Renderer` produce il pannello e incorpora i dati server come JSON non eseguibile.
6. `audit.js` osserva CSSOM, iframe Gutenberg, custom properties e stili calcolati.
7. Il browser genera CSV/JSON senza inviare dati a endpoint esterni.

## Global Styles

Il collector richiama `wp_get_global_stylesheet()` separatamente per `variables`, `presets`, `styles` e per il risultato completo. Per ogni sezione conserva CSS, byte, hash, numero indicativo di blocchi e custom properties dichiarate. Il renderer usa esclusivamente testo escapato dentro `pre`: il CSS raccolto non viene inserito in un tag `style` applicativo.

Il browser conserva il testo originale e può produrre una vista leggibile con un formatter non distruttivo che riconosce stringhe, commenti, parentesi e parentesi quadre. Copia e download operano sulla vista attiva; il report JSON continua a contenere il sorgente originale.

I supporti Gutenberg mantengono separati il valore dichiarato dal tema via PHP e il valore effettivo ricavato dalle Global Settings, perché `theme.json`, core e personalizzazioni utente possono produrre un risultato anche in assenza del vecchio `add_theme_support()`.

## Moduli

Un modulo implementa quattro metodi:

```php
interface Module_Interface {
    public function id(): string;
    public function label(): string;
    public function is_detected(): bool;
    public function collect(): array;
}
```

La registrazione avviene tramite l'action `pin_css_audit_register_modules`, che riceve un `Module_Registry`. Un modulo deve raccogliere soltanto dati; azioni amministrative specifiche devono essere separate e protette da capability e nonce.

## Sicurezza guest

- La modalità è disabilitata per default.
- La parola chiave è memorizzata con `wp_hash_password()`.
- Una whitelist non vuota è un secondo fattore: keyword e IP devono corrispondere.
- Per evitare spoofing non vengono letti automaticamente `X-Forwarded-For` o header analoghi.
- Il parametro segreto viene rimosso dall'URL inserito nel report.
- Le risposte audit inviano `no-cache`, `no-referrer` e `noindex`.

Un'installazione dietro reverse proxy può ridefinire la determinazione dell'IP in una versione futura, ma solo con una lista esplicita di proxy attendibili.

## Loader MU

Il loader contiene soltanto un `require_once` verso il plugin normale. L'installazione:

- richiede `activate_plugins` e `manage_options`;
- usa nonce e WordPress Filesystem API;
- non sovrascrive un file omonimo non riconosciuto;
- è reversibile dalla stessa schermata.

## Confronto editor/frontend

I report completi includono una sezione `runtime`. Il confronto amministrativo è client-side e considera:

- identità dei fogli;
- valori delle custom properties `--wp--*`;
- font, colori, line-height, background e larghezza massima di elementi campione.

Una differenza è un indizio, non automaticamente un difetto: l'iframe e i wrapper dell'editor possono richiedere regole intenzionalmente differenti.
