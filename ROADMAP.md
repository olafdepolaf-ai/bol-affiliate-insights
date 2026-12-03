# Status en open werk

Laatst bijgewerkt: 3 december 2026. Dit bestand beschrijft de code in deze repo; de productieomgeving is niet gecontroleerd. De genegeerde `TODO.md` bevat oudere werknotities en is geen actuele takenlijst.

## Huidige status

- Actieve plugin: TB Money Manager 0.3.7 in `tb-money-manager/`; release-tag `tbmm-v0.3.7`. Het nieuwe tweestapsreleasescript wordt vanaf de volgende versie gebruikt.
- Aanwezig in code: Bol.com-rapportage en linkgenerator, TradeTracker-rapportage en productfeed, Awin-dashboard en instellingen, Google Search Console/AdSense via Site Kit, en ThirstyAffiliates-linkscans.
- De oude zelfstandige Bol-plugin staat onder `archief/bol-affiliate-insights/` en maakt geen deel uit van de TB Money Manager-releasezip. Zie het README-bestand daar.
- Statische compatibiliteitscontrole: WordPress 7.1.5 is de huidige stabiele versie op de datum hierboven; 7.2 is nog een release candidate. Een volledige runtimecontrole op 7.1.5 en 7.2 is nog niet uitgevoerd.

## Eerst oppakken

1. **Draaitest op een actuele WordPress-installatie.** Controleer activatie, database-upgrade, alle admin-tabs, AJAX-acties, CSV-export en GitHub-updatecontrole. Test met de werkelijk gebruikte PHP-versie en geïnstalleerde plugins. Leg de uitkomst en versies hier vast.
2. **Site Kit-koppeling toetsen.** `SiteKitBridge.php` gebruikt interne Site Kit-klassen en `get_data()`; dit is de meest breukgevoelige afhankelijkheid. De constructor en gebruikte methoden bestaan nog in de nagekeken Site Kit-bron, maar de resultaten moeten op de geïnstalleerde versie worden getest.
3. **Externe plugindata toetsen.** Controleer of ThirstyAffiliates nog `thirstylink` en `_ta_destination_url` gebruikt en of de Redirection-404-tabel en kolommen overeenkomen met de geïnstalleerde versie. De lokale Site Kit-kopie is versie 1.179.0 en kan verouderd zijn.
4. **Back-up bij host verifiëren.** Controleer in Hetzner of automatische back-ups van de volledige WordPress-database actief zijn, hoe lang ze worden bewaard en of herstel van een afzonderlijke database mogelijk is. Meet de omvang via het hostingpaneel of `wp db size --tables` als WP-CLI beschikbaar is. Er is geen live database gekoppeld aan deze repo, dus omvang en dekking zijn nog onbekend.

## Veiligheid en robuustheid

Code-audit op 3 december 2026: grafiekparameters worden begrensd zodat een onbekende granulariteit geen eindeloze lus veroorzaakt; week- en maandindeling van de grafiek zijn gecorrigeerd; willekeurige link-URLs volgen alleen veilige redirects; API-verzoeken met credentials volgen geen redirects; CSV-datums en spreadsheetcellen worden gevalideerd; dynamische linktekst wordt als tekst in de DOM geplaatst. Scan- en databasefouten worden aan de beheerder gemeld. Awin- en TradeTracker-maandrapporten bewaren voortgang en stoppen na een tijdsbudget. Beheeracties controleren nonces en onverwachte invoertypes worden afgevangen. Deze aanpassingen zijn statisch gecontroleerd; een WordPress-draaitest en PHP-lint moeten nog plaatsvinden.

Resterende technische taken:

- **Scanconcurrentie:** twee beheerders kunnen tegelijk een unmanaged-linkscan starten; de tweede start leegt nu de resultaten van de eerste. Voeg een scan-ID of lock toe en controleer batches tegen dat ID.
- **Grote sites:** unmanaged scanresultaten en sommige linklijsten worden volledig in geheugen geladen en als één tabel getoond. Voeg serverpaginering toe als de site veel links heeft.
- **Externe diensten:** test trage en ongeldige antwoorden van Bol.com, TradeTracker en Awin in een WordPress-testomgeving. De nieuw toegevoegde tijdsbudgetten moeten met echte accounts worden gevalideerd.

## Productwensen uit oudere notities, nog te bevestigen

- Vonklinks ombouwen; gewenste URL-structuur en migratiescope zijn nog niet beschreven.
- Google-tab minder afhankelijk maken van de interne Site Kit-API.
- Diepere Bol-inzichten en aanvullende Google Analytics-data.
- Awin-linkgenerator; Awin-dashboard en instellingen bestaan al, dus het oudere plan om Awin vanaf nul te bouwen is achterhaald.

Prioriteit en scope van deze productwensen worden door de bijdragers bepaald voordat implementatie begint.
