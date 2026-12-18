# DJ VLIEGTUIG RADIO

Webapp die toont welk vliegtuig er nu boven je vliegt (bij Schiphol of elders), met volkslied, regeringsleider en landenfeiten.

- `index.html` – de app
- `proxy.php` – haalt de externe data op via je eigen server (geen CORS-problemen)

Live op https://fodis.nl/fly/. De server haalt elke 5 minuten de nieuwste versie van `main` op via een cronjob (`deploy-fly.php`, buiten `public_html`).

## Zone-alarm (`zone-alarm/`)

Losse telefoon-app: piept als je met de Caddy een zero-emissiezone nadert (schatting op rijrichting en snelheid). Zonegrenzen komen uit OpenStreetMap (Overpass) of uit een geplakte GeoJSON. Hulpmiddel; de borden gelden.

## Startpagina (`apps/`)

Overzicht met links naar alle losse apps: https://wouter-fodis.github.io/vlieg/apps/
