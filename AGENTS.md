# Ontwikkelen aan TB Money Manager

Dit bestand is het startpunt voor iedere ontwikkelaar en AI-assistent. Lees ook [README.md](README.md) voor de functies en [ROADMAP.md](ROADMAP.md) voor status en open werk. Beoordeel wijzigingen zelf; AI-assistentie vervangt geen review of test op een WordPress-installatie.

## Scope en codekaart

- Werk voor de actieve plugin in `tb-money-manager/`. `archief/bol-affiliate-insights/` is oude, zelfstandige code. `tools/` bevat in de publieke repo alleen een notitie; de lokale hulpscripts worden niet gedeeld.
- **Start van Mathieu's werk:** vraag de beheerder van deze repository om de lokale overdracht `tools/MATHIEU-OVERDRACHT.md` en om relevante tools voordat je aan sitegebonden affiliate-links, migraties of rapportages werkt. Dit bestand en de tools staan bewust niet op GitHub. Vraag om actuele configuratie via een passend privé-kanaal; zet geen credentials of productiegegevens in Git of in een issue.
- `tb-money-manager.php` laadt de plugin. `src/Plugin.php` registreert de services en adminonderdelen. `src/Admin/` bevat de UI en AJAX-handlers.
- `src/Service/` bevat TradeTracker, Awin en de linkscanners. `src/Bol/` bevat Bol.com-API, rapporten en instellingen. `src/Google/SiteKitBridge.php` kapselt het gebruik van interne Site Kit-klassen af.
- `src/UpdateChecker.php` en `release.sh` zijn gekoppeld aan GitHub Releases. Het releasescript bereidt een versie op een werkbranch voor en publiceert pas na de merge vanaf `main`.
- De pluginheader en releasezip moeten dezelfde versie dragen. Een commit of push maakt wijzigingen nog niet beschikbaar via WordPress-updates; daarvoor is een nieuwe GitHub Release nodig.

## Belangrijke afspraken

- Houd API-sleutels, tokens, exports en productiegegevens buiten Git. Voer credentials in via de WordPress-beheerpagina.
- Voor adminacties: controleer rechten en nonce, valideer invoer en escape uitvoer. Gebruik voor willekeurige externe URLs `wp_safe_remote_get()` zodat ook redirects worden getoetst.
- ThirstyAffiliates (`thirstylink`, `_ta_destination_url`), Redirection (`redirection_404`) en Google Site Kit zijn externe afhankelijkheden. Wijzigingen aan hun interne data of API vereisen een controle tegen de geïnstalleerde versie en een draaitest.
- Nederlands is de brontaal (`tbmm`). Gebruik WordPress-vertaalfuncties voor nieuwe zichtbare tekst en werk `languages/tbmm.pot` bij wanneer strings veranderen.
- Behoud bestaande lokale wijzigingen van anderen. Werk allebei op een eigen branch en maak een pull request naar `main`. Een goedkeurende review is niet verplicht: de maker mag de eigen PR mergen na de controles hieronder. Push niet rechtstreeks naar `main`.
- Olaf en Mathieu mogen allebei een release publiceren. Spreek vooraf af wie de release-PR en publicatie doet, zodat niet tegelijk twee versies worden uitgebracht. Gebruik `bash tb-money-manager/release.sh prepare patch` op een schone werkbranch, commit de versie en zip in de PR, en gebruik na de merge `bash tb-money-manager/release.sh publish` op een bijgewerkte, schone `main`.
- Controleer vóór een ingrijpende update of er een recente herstelbare back-up van de volledige WordPress-database bij de host is. Een Git-rollback herstelt geen databasewijzigingen; de drie eigen TB Money Manager-tabellen zijn vooral caches en scanresultaten.

## Controle vóór een pull request

1. Draai PHP-lint op de gewijzigde PHP-bestanden en `bash -n tb-money-manager/release.sh` als het script verandert.
2. Controleer de relevante adminpagina, AJAX-actie en externe koppeling in een WordPress-testomgeving. Voor deze repo is geen geautomatiseerde WordPress-testomgeving aanwezig.
3. Draai `git diff --check` en controleer dat er geen credentials of lokale exports zijn toegevoegd.
4. Werk README en ROADMAP bij als gedrag, afhankelijkheden of status veranderen.
