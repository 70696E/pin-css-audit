# PIN CSS & Gutenberg Audit

Repository di sviluppo del plugin WordPress **PIN CSS & Gutenberg Audit**.

Il codice installabile si trova in [`pin-css-audit/`](pin-css-audit/). Il plugin analizza CSS, Global Styles, supporti Gutenberg e differenze fra frontend ed editor senza modificare la pagina osservata.

## Release ZIP

Dopo il primo commit, genera un archivio contenente soltanto file tracciati da Git:

```bash
python tools/build-release.py
```

Prima del primo commit è disponibile la modalità esplicita:

```bash
python tools/build-release.py --allow-untracked
```

Il risultato viene scritto in `dist/pin-css-audit-VERSION.zip`. La directory `dist/` è ignorata da Git; gli ZIP vanno pubblicati come asset delle GitHub Releases.

Il builder verifica sintassi, versione, struttura e permessi dell’archivio. Le directory nello ZIP sono `0755` e i file `0644`.

## Licenza

Distribuito secondo i termini della [GNU General Public License v2.0 o successiva](LICENSE).

