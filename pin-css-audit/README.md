# PIN CSS & Gutenberg Audit

Plugin WordPress diagnostico e read-only per osservare la cascata CSS lato server e browser e confrontare frontend ed editor Gutenberg.

## Avvio rapido

1. Installa `pin-css-audit` in `wp-content/plugins/`.
2. Attivalo e apri **PIN Tools → CSS & Gutenberg Audit**.
3. Da amministratore usa la voce nella Admin Bar oppure `?pin-css-audit=1`.
4. Esporta un report JSON per ogni pagina campione prima e dopo la migrazione del tema.

La documentazione operativa completa è in [readme.txt](readme.txt).

## Filosofia

Il plugin separa osservazione, interpretazione e intervento. Non deregistra CSS e non inietta il risultato di `wp_get_global_stylesheet()`, così il test non altera la cascata che sta misurando.

Gli asset dell’interfaccia diagnostica usano file esterni per impostazione predefinita. Una modalità inline selezionabile rende il pannello utilizzabile anche su installazioni con mapping personalizzati di `wp-content`, proxy o ottimizzatori che riscrivono gli URL dei plugin.

Gli output di `wp_get_global_stylesheet()` possono essere alternati fra sorgente originale e vista leggibile. La formattazione avviene soltanto nel browser; il JSON conserva sempre il CSS originale.
