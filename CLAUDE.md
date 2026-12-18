# DJ VLIEGTUIG RADIO: overdracht

Zusterproject: DJ Vliegtuig Discovery (`wouter-fodis/dj-vliegtuig-discovery`, fodis.nl/dj-vliegtuig-discovery). Wijzigingen voor Discovery horen niet in deze repo.

Webapp die laat zien welk vliegtuig er nu boven je vliegt (bij Schiphol of een andere grote luchthaven, wereldwijd), en daar muziek en landinfo bij toont. De vliegtuigen zijn de dj: het land van het toestel dat boven je is, bepaalt welk volkslied of welke radiozender er speelt.

Live: https://fodis.nl/fly/ · Repo: `wouter-fodis/vlieg` (publiek, geen geheimen erin).

## Bestanden

| Bestand | Wat |
|---|---|
| `index.html` | De hele app: HTML, CSS en JS in één bestand, geen build-stap. |
| `proxy.php` | Haalt alle externe data op namens de browser (CORS), met een cache en een whitelist van hosts. Bevat ook `?icy=<zender-uuid>` voor de radiotekst. |
| `zone-alarm/index.html` | Losse app (los van DJ Vliegtuig): alarm bij naderen van een zero-emissiezone. GPS + rijrichting, zones uit Overpass of eigen GeoJSON, alles in `localStorage`. Ook puur ASCII. |
| `borrel/index.html` | Losse app (los van DJ Vliegtuig): borrel-planner. Draait op GitHub Pages (`wouter-fodis.github.io/vlieg/borrel/`), praat met fodis.nl via `proxy.php?borrel=1` (lokaal: `../proxy.php?borrel=1`); proxy.php laadt `borrel-api.php` en haalt die zelf van GitHub (main) als hij ontbreekt of ouder is dan 5 minuten, zodat het deployscript op de server niet aangepast hoeft. Puur ASCII. Ingebakken treinnetwerk (`S` stations, `E` verbindingen met minuten), Dijkstra + 2 min per tussenstation. Gasten geven alleen op waar ze vandaan komen (plaats/adres/station via Nominatim of gps, `mode: 'plaats'`), geen vervoerkeuze. Reistijd: naar een van de 3 dichtstbijzijnde stations (hemelsbreed x 1,3 op 15 km/u + 3 min), dan de trein; rechtstreeks fietsen (x 1,25 op 15 km/u) als dat sneller is. Oude aanmeldingen met `ov`/`fiets`/`auto` rekenen nog op de oude manier. Score = kwadratisch gemiddelde van alle reistijden, gewogen per persoon. Top 8 op reistijd, stations met iets van elke gekozen soort (eten/drinken/dansen/activiteit) gaan voor, top 5 getoond. "Mijn borrels" en sleutels alleen in `localStorage` `borrel-mine-v1`; beheerlink = `#b-<id>.<adminsleutel>`. Ververst elke 15 s. |
| `borrel-api.php` | Opslag voor de borrel-app: een JSON-bestand per borrel in `domains/fodis.nl/fly-borrel/` (reserve `fly/borrel-data/` met .htaccess). Geen accounts: organisator en elke gast krijgen een sleutel, alleen de hash wordt bewaard. Fiets/auto-locaties afgerond op 2 decimalen (~1 km). Ook `?venues=<station>&lat&lon` (Overpass, 1 dag cache in `venues/`), `?geo=` en `?rev=` (Nominatim, alleen NL, 1 dag cache in `geo/`). CORS voor github.io en fodis.nl. |
| `deploy/deploy-fly.php` | Deployscript. Staat op de server in `/home/fodis/deploy-fly.php`, niet in deze map. |

## Vormgeving

Futuristische luchthaven (jaren 60, grijs), sinds 10 okt 2026. Alles staat in een eigen blok onderaan de `<style>` ("Futuristische luchthaven"), dat de oude variabelen overschrijft: ruw beton met naden als achtergrond, koppen, menu en route als **wit bewegwijzeringsbord met zwarte letters en rand** (zoals een "Information"-bord), hoofdknop als wit bord, vluchtnummer als **split-flap-bord** in een grafiet lijst (`setFlaps()`: elk teken een tegel die even doorbladert, niet bij `prefers-reduced-motion`), vluchtgegevens en "Nu op de radio" als zwarte vertrekbord-tegels, landinfo als effen licht vlak (eigen kleurvariabelen binnen `.country`), standaard ingeklapt tot portret + naam met knop "Meer over het land" (`setCountryOpen`, `localStorage` `flyCountryOpen`), radar als beeldbuis van een jaren-60-tv, **plat getekend** sinds 11 okt 2026: geen slagschaduw, laag erachter, verlopen of glans (`.tv`: lichte kast zonder poot, zwarte afgeronde beeldbuis met alleen scanlijnen in `.tv-glass` met `pointer-events:none`, grijs paneel met luidsprekerrooster, afstemschaal en de zoomknoppen `zoomIn`/`zoomOut` als 3D-draaiknoppen, het enige met diepte). Accentkleur alleen amber (`--sign-yellow`) voor wat nu speelt. Lettertypen: Barlow (Condensed) plus Space Mono voor alles wat van een vertrekbord komt.

**Eerdere ontwerpen:** branch `retro-bruin` (hout, oranje, groene frames, zelfde tv) en `voor-retro-design` (het origineel). Terugzetten = de bestanden van die branch op `main` zetten en pushen.

## Afspraken in de code

- **`index.html` is puur ASCII.** Speciale tekens staan als `\uXXXX` in JS of als `&#NNN;` in HTML. Reden: de server/editor verminkte UTF-8 (pijl werd `&#8594;`, puntje werd `�`). Schrijf je nieuwe tekst met speciale tekens, zet die dan om voordat je opslaat.
- **Alle UI-tekst gaat via `t('sleutel', {vars})`.** Het woordenboek `I18N` staat bovenin het script, met `nl`, `en` en `de`. Statische HTML gebruikt `data-i18n="sleutel"` en `data-i18n-attr="attr:sleutel"`.
- **Taalkeuze:** opgeslagen keuze, anders de browsertaal (nl/de), anders Engels. Wisselen herlaadt de pagina.
- **Noem een lokale variabele nooit `t`.** Die overschaduwt `t()`. Gebruik `tgt` voor `anthemTarget(...)`.
- Getallen en tijden via `LOCALE`, `dec(n, digits)` en `fmtInt`/`fmtBig`; landnamen via `countryName(iso)` (Intl.DisplayNames).
- Commentaar in de code is in het Nederlands.

## Deploy

1. Push naar `main`.
2. Een cronjob op de DirectAdmin-server (gebruiker `fodis`) draait **elke minuut**:
   `/usr/local/bin/php -q /home/fodis/deploy-fly.php >> /home/fodis/deploy-fly.log 2>&1`
3. Het script vraagt de nieuwste commit op via `github.com/<repo>.git/info/refs`, zonder API-limiet. Is die nieuw, dan haalt het `index.html` en `proxy.php` van precies die commit op via raw.githubusercontent.com en vervangt het ze atomair in `public_html/fly/`. De laatst uitgerolde commit staat in `/home/fodis/.deploy-fly-commit`.
4. Alleen `index.html`, `proxy.php` en `borrel-api.php` worden uitgerold (de rest, zoals `borrel/`, staat op GitHub Pages). Een nieuw bestand moet dus ook in `$FILES` in het deployscript, en dat script moet je met de hand op de server vervangen.

Let op: fodis.nl is een WordPress-site van het bedrijf. `public_html` in de thuismap is een symlink naar `domains/fodis.nl/public_html`.

## Databronnen (allemaal via `proxy.php`, behalve audio en afbeeldingen)

| Bron | Waarvoor | Cache |
|---|---|---|
| adsb.lol, airplanes.live (reserve) | Vliegtuigposities, elke 2 s | 1 s |
| adsbdb.com, daarna hexdb.io | Route per vluchtnummer (ook zonder voorloopnullen: AMX025 → AMX25) | 1 dag |
| Wikidata SPARQL | Regeringsleider + portret, democratie-index (EIU, via de eigenschap op Q326174), landenfeiten, bekende bands | 1 dag |
| Wereldbank-API | Inwoners, bbp, levensverwachting, internetgebruik | 1 dag |
| Frankfurter | Wisselkoersen (bedragen in euro) | 1 uur |
| The Economist big-mac-data (GitHub CSV) | Big Mac-index | 1 dag |
| Apple Music RSS (`rss.marketingtools.apple.com`) | Top 5 per land | 1 uur |
| radio-browser.info (de1/at1/nl1) | Radiozenders per land en genre | 1 dag |
| Nominatim (OSM) | Plaatsnaam bij je locatie, zoeken | 1 dag |
| Overpass (OSM) | Plaatsnamen op de radar | 1 dag |
| Wikimedia Commons | Volksliederen (audio rechtstreeks in de browser), portretten | n.v.t. |
| OurAirports (publiek domein) | Luchthavens en baankoppen, ingebakken in `AIRPORTS`/`RWYS` | n.v.t. |

**Afgewezen of verwijderd:** Our World in Data (blokkeert de server, 502), Open-Meteo (gratis versie alleen niet-commercieel), Schiphol Flight API (alleen voor passagiers), REST Countries (sleutel nodig). De tabbladen Kunst en Auto's zijn verwijderd omdat ze slecht werkten. "Best verkochte auto" en "langst op nummer 1" zijn bewust weggelaten, want daar is geen live bron voor.

## Hoe het werkt (kern)

- **Boven je:** het toestel dat binnen `LOOKAHEAD_S` (40 s) je straal in komt, berekend met doorgerekende positie, snelheid en richting (dichtstbijzijnd punt). Het huidige toestel blijft staan, tenzij een ander minstens 8 s eerder boven je is.
- **In de lucht** (`inAir`): niet `ground` en hoogte > 0 of > 50 kn; Schiphol ligt onder zeeniveau, dus landers en vertrekkers melden daar soms -100 ft (sinds 13 okt 2026, daarvoor telden die niet mee).
- **Straal en hoogte:** bij een baankop 1 km en alleen toestellen onder `MAX_ALT_FT` (7000 ft). Bij Mijn locatie of Zelf invoeren 5 km (`FREE_RADIUS_KM`) en telt elk vliegend toestel, ook op kruishoogte (`altOk`, `atRunway`; sinds 11 okt 2026, daarvoor gold de hoogtegrens overal en pakte de app ver van een vliegveld nooit iets). Schuif tot 10 km.
- **Plekken:** 1094 grote luchthavens wereldwijd (OurAirports `large_airport` met lijnvluchten, banen vanaf 4000 ft met coördinaten; sinds 10 okt 2026, daarvoor 256 in Europa). `AIRPORTS` = `[icao, iata, naam, land, lat, lon, werelddeel, plaats]` (plaats leeg als die al in de naam staat). Per baankop een punt 100 m voorbij de kop, op het verlengde van de middenlijn. Schiphol houdt zijn baannamen (Polderbaan enz.); standaardplek is `polderbaan-18r`.
- **Plek kiezen:** knop `#spotBtn` opent een zoekbaar bord (`<dialog id="spotDlg">`): zoeken op naam, stad, land, IATA of ICAO (accentongevoelig, plus `CITY_ALIAS` voor Nederlandse/Duitse stadsnamen), tabjes Recent (`localStorage` `flyRecent`), Dichtbij (25 dichtstbijzijnde vanaf de huidige plek) en per werelddeel, met een rij landen om naar te springen. Knop **Willekeurige luchthaven** (`randomAirport`, sinds 13 okt 2026): gaat naar een baankop die nu in gebruik is, bij voorkeur op een drukke luchthaven. Volgorde: luchthavens waar het nu dag is (7-23 uur zonnetijd) met 2+ banen, dan de rest waar het dag is, dan nacht; willekeurig binnen elke groep, nooit de huidige. Twee tegelijk ophalen (elk via een andere bron), tot 12. `activeEnds` telt per kop toestellen in de aan- of uitvliegroute (tot 8 km buiten de kop, max 0,7 km naast de middenlijn, in de lijn van de baan, onder 12.000 ft, 60-260 kn). Score = 5 x toestellen op de beste kop + toestellen onder 10.000 ft in de buurt; vroeg stoppen bij 2+ op de kop en 6+ in de buurt, anders na 6 met een treffer. Geen treffer: drukste luchthaven, kop bij het laagste toestel. Zet hem bij Recent. De verborgen `<select id="spot">` blijft de bron van waarheid; de knoptekst volgt zijn `value` via een eigen setter (`syncSpotBtn`).
- **Land van een toestel** (`anthemTarget`): bij een vertrekker de bestemming; bij een lander (bestemming binnen 60 km van je plek) het land van herkomst.
- **Geluid (de mixer):** maximaal 3 landen tegelijk, volume naar afstand. De dj (het laatste toestel dat binnen je straal was) blijft op minstens `HOLD_LEVEL` (80%) spelen tot er een nieuw toestel binnen je straal komt. Andere toestellen klinken zacht mee in de ruimte die overblijft. **Overgang:** is het dj-toestel uit je straal en nadert een nieuw toestel (tussen 1,6× en 1× de straal), dan zakt de dj geleidelijk van 80% naar 50% en komt het nieuwe land op van 0 naar 50%; bij binnenkomst neemt het nieuwe land over. Volumes veranderen hooguit 20% per seconde (radio, `setLevel`) of met een tijdconstante van 0,8 s (volksliederen).
  - **Volksliederen:** via Web Audio, met fades, ook op iOS.
  - **Radio:** gewone audio-elementen; zenderstreams staan geen Web Audio toe. Fades via `audio.volume`. iOS negeert volume, dus daar speelt alleen het dichtstbijzijnde land.
  - **Genres** via de tags van radio-browser. Is er geen (werkende) genrezender, dan speelt de populairste, met een melding. Bij "Populairste zender" gaat de publieke jongerenzender voor (`RADIO_HINT`: 3FM, Trójka, NRK P3…).
  - **Curatie** (`CURATED`, sinds 10 okt 2026): per land `fav` (volledige zenders, gaan voor, in die volgorde; bij een genre alleen als hun tags passen) en `block` (stationuuid's, spelen nooit). Volgorde in `findRadio`: favorieten, dan `RADIO_HINT`, dan de rest op populariteit. **Cureerpagina:** `?cureer` of `?cureer=NL` opent een scherm per land en genre met beluisteren, favoriet en afkeuren, plus "De app speelt nu". Wijzigingen staan eerst in `localStorage` `flyCurated` (gaan voor op `CURATED`, alleen in die browser); **Exporteer** geeft `const CURATED = {...};`, dat je in `index.html` vervangt en pusht. Daarna geldt het voor iedereen.
  - **Speellijst:** met een afspeelknop kies je zelf een zender en staat de dj uit; "Terug naar live" zet hem weer aan. Bij nummers (radiotekst) staat een groene **Spotify**-knop: zoekt artiest + titel via `open.spotify.com/search/...` (opent de app op de telefoon), telt mee als `spotify` in de statistieken.
- **Kop en menu** (sinds 13 okt 2026): alleen de titel met rechts een menuknop (`#menuBtn`, drie streepjes, wordt een kruis). Het menu (`#menu`, wit bord) bevat RADIO en DISCOVER (/dj-vliegtuig-discovery/) met slogan per taal (`tagRadio`, `tagDiscover`), Delen (Deel + WhatsApp) en Taal (NL EN DE als tekst, actieve onderstreept). Sluit bij tikken ernaast of Escape. **Deelknoppen** staan daarnaast onderaan de pagina (`footer.foot`); alle deelknoppen hebben `data-share="link"|"wa"`, geen id's meer.
- **Delen** (`shareLink`, `applyShared`): knop "Deel" maakt een link met `spot=<baankop-id>` of `at=lat,lon` (~100 m) plus `name`, `r`, `mode` (radio/anthem) en `genre`. Een gedeelde link gaat voor op opgeslagen instellingen. **WhatsApp-knop** (`shareWa`) opent `wa.me/?text=` met `shareMessage()`: plek (bij Mijn locatie de plaatsnaam uit `herePlace`) en straal, radio + genre of volksliederen, een vast gekozen zender, en de laatste 8 regels uit de speellijst (tijd, vlag, nummer of zender). De gewone Deel-knop stuurt dezelfde tekst mee in het deelmenu.
- **Banen op de radar:** elke baankop is een stip met de kopnaam en is klikbaar (`radarHits`, klik → `selectSpot`). **In gebruik** (`trackRunways`, elke seconde): kwam er de laatste 10 minuten een toestel onder 2500 ft binnen 1,5 km over de kop, in de lijn van de baan, dan is de stip geel en staat er "in gebruik" achter de baan in de keuzelijst. Vertrekkers die over de andere kop klimmen tellen ook mee voor die kop.
- **Zoom op de radar:** `viewTarget`/`viewKm` (straal in km, 2 tot 30, standaard 8 NM ~ 15 km, `localStorage` `flyZoom`). Knoppen +/−, scrollwiel, knijpen met twee vingers (canvas `touch-action: pan-y`, zodat de pagina nog scrolt). Zoom glijdt zacht. De ophaalstraal (`fetchNm()`) groeit mee boven 8 NM; Overpass zoekt dan 32 km in plaats van 16. Sporen staan in km, zodat ze na zoomen kloppen. Boven 16 km: geen labels bij baankoppen en andere toestellen (alleen bij het toestel boven je).
- **Geen vluchtdata** (nog niet geladen, of 2+ mislukte rondes op rij): op de radar een draaiende zoekstraal met "DJ Vliegtuig zoekt even naar vluchten…" (`drawSearching`, `flightsLoaded`). De statusregel blijft rustig (`retrying`, na 10 missers `feedDown`), nooit rood en zonder technische fout; die staat in de console.
- **Statistieken** (eigen teller, sinds 12 okt 2026): `track(e, kenmerken)` stuurt met `sendBeacon` naar `proxy.php?hit`. Gebeurtenissen: `view` (taal, apparaat, app/browser, verwijzer), `start` (modus, genre), `spot` (ICAO of gps/custom, nooit coördinaten), `plane` (land van de dj), `share`, `minute` (elke minuut met geluid aan = luistertijd), `install`. Niet op `?stats`/`?cureer`, niet lokaal, bots (ook HeadlessChrome) tellen niet. Opslag per dag in `domains/fodis.nl/fly-stats/JJJJ-MM-DD.json` (buiten public_html; reserve `fly/stats-data/` met .htaccess). Unieke bezoekers = hash van IP + browser met een zout per dag; als een nieuwe dag begint, worden zout en hashes van oudere dagen weggegooid en blijft alleen `uv` over. Geen cookies. **Bekijken:** fodis.nl/fly/?stats, alleen voor ingelogde WordPress-gebruikers met `edit_pages` (proxy.php laadt daarvoor `wp-load.php`). 7/30/90 dagen, kerncijfers, bezoekers per dag, toplijsten.
- **Layout:** linkerkolom vlucht, radar, landinfo (radar boven de landinfo).
- **Groet:** bij vertrek "Doei allemaal, goede vlucht!" in de taal van de bestemming (`GREET`, 41 talen). Bij landing "Welkom in <plaats>!" in de taal van het vliegtuig, plus een zin over het land van de luchthaven (`HOSTS`, 44 landen) in de taal van de app. Voorlezen via de spraak van de browser.

## Testen

Er is geen testsuite in de repo. Tijdens de bouw is getest met Playwright (Python, Chromium staat in de werkomgeving), met nagemaakte antwoorden voor `proxy.php?url=...` en `?icy=`. Scenario's die het waard zijn om opnieuw te maken:
- een toestel dat wegvliegt (de dj blijft op 80%) en een overname door een nieuw toestel;
- een genre zonder zender (terugval naar de populairste);
- een zelf gekozen zender en "Terug naar live";
- de drie talen en een Franse browser (wordt Engels);
- de Up next/Now playing-labels.

## Openstaande ideeën

- **Serverbelasting** (niet gedaan):
  - één gedeelde vluchtcache per gebied in plaats van per gebruikerslocatie;
  - pauzeren als het tabblad niet zichtbaar is;
  - de cachebestanden in de tijdelijke map opruimen.
  - Grens nu grofweg: tientallen gelijktijdige gebruikers, dan gaan de vluchtbronnen afremmen.
- **Welkomstzin:** de zin over het land staat nu in de taal van de app. Volledig in de taal van het vliegtuig zou 44 × 41 vertalingen vragen.
- **Lijst luchthavens:** eventueel inperken tot de drukste (bijv. top 50 op passagiers).
