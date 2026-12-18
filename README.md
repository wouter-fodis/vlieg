# DJ VLIEGTUIG RADIO

Webapp die toont welk vliegtuig er nu boven je vliegt (bij Schiphol of elders), met volkslied, regeringsleider en landenfeiten.

- `index.html` – de app
- `proxy.php` – haalt de externe data op via je eigen server (geen CORS-problemen)

Live op https://fodis.nl/fly/. De server haalt elke 5 minuten de nieuwste versie van `main` op via een cronjob (`deploy-fly.php`, buiten `public_html`).

## Zone-alarm (`zone-alarm/`)

Losse telefoon-app: piept als je met de Caddy een zero-emissiezone nadert (schatting op rijrichting en snelheid). Zonegrenzen komen uit OpenStreetMap (Overpass) of uit een geplakte GeoJSON. Hulpmiddel; de borden gelden.

## Borrel-planner (`borrel/` + `borrel-api.php`)

Maak een borrel aan, deel de link, gasten melden zich aan met OV (station), fiets of auto (plaats). De app kiest vijf plekken waar de groep samen het eerlijkst naartoe reist (gewogen per persoon) en toont echte restaurants, kroegen, clubs en activiteiten in de buurt (OpenStreetMap). Pagina op GitHub Pages: https://wouter-fodis.github.io/vlieg/borrel/ , opslag via `borrel-api.php` op fodis.nl/fly.

## Startpagina (`apps/`)

Overzicht met links naar alle losse apps: https://wouter-fodis.github.io/vlieg/apps/
