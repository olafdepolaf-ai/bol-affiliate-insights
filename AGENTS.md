# Ontwikkelen aan TB Money Manager

Dit bestand is het startpunt voor iedere ontwikkelaar en AI-assistent. Lees ook [README.md](README.md) voor de functies en [ROADMAP.md](ROADMAP.md) voor status en open werk. Beoordeel wijzigingen zelf; AI-assistentie vervangt geen review of test op een WordPress-installatie.

## Scope en codekaart

- Werk voor de actieve plugin in `tb-money-manager/`. `archief/bol-affiliate-insights/` is oude, zelfstandige code. `tools/` bevat in de publieke repo alleen een notitie; de lokale hulpscripts worden niet gedeeld.
- **Start van Mathieu's werk:** vraag de beheerder van deze repository om de lokale overdracht `tools/MATHIEU-OVERDRACHT.md` en om relevante tools voordat je aan sitegebonden affiliate-links, migraties of rapportages werkt. Dit bestand en de tools staan bewust niet op GitHub. Vraag om actuele configuratie via een passend privé-kanaal; zet geen credentials of productiegegevens in Git of in een issue.
- `tb-money-manager.php` laadt de plugin. `src/Plugin.php` registreert de services en adminonderdelen. `src/Admin/` bevat de UI en AJAX-handlers.
- `src/Service/` bevat TradeTracker, Awin en de linkscanners. `src/Bol/` bevat Bol.com-API, rapporten en instellingen. `src/Google/SiteKitBridge.php` kapselt het gebruik van interne Site Kit-klassen af.
- `src/UpdateChecker.php` en `release.sh` zijn gekoppeld aan GitHub Releases. Het releasescript commit en pusht direct naar `main`; voer het niet uit tijdens gewone ontwikkeling.
- De pluginheader en releasezip moeten dezelfde versie dragen. Een commit of push maakt wijzigingen nog niet beschikbaar via WordPress-updates; daarvoor is een nieuwe GitHub Release nodig.

## Belangrijke afspraken

- Houd API-sleutels, tokens, exports en productiegegevens buiten Git. Voer credentials in via de WordPress-beheerpagina.
- Voor adminacties: controleer rechten en nonce, valideer invoer en escape uitvoer. Gebruik voor willekeurige externe URLs `wp_safe_remote_get()` zodat ook redirects worden getoetst.
- ThirstyAffiliates (`thirstylink`, `_ta_destination_url`), Redirection (`redirection_404`) en Google Site Kit zijn externe afhankelijkheden. Wijzigingen aan hun interne data of API vereisen een controle tegen de geïnstalleerde versie en een draaitest.
- Nederlands is de brontaal (`tbmm`). Gebruik WordPress-vertaalfuncties voor nieuwe zichtbare tekst en werk `languages/tbmm.pot` bij wanneer strings veranderen.
- Behoud bestaande lokale wijzigingen van anderen. Maak een branch, laat de diff beoordelen en test op een WordPress-omgeving voordat een release wordt gemaakt.

## Controle vóór een pull request

1. Draai PHP-lint op de gewijzigde PHP-bestanden en `bash -n tb-money-manager/release.sh` als het script verandert.
2. Controleer de relevante adminpagina, AJAX-actie en externe koppeling in een WordPress-testomgeving. Voor deze repo is geen geautomatiseerde WordPress-testomgeving aanwezig.
3. Draai `git diff --check` en controleer dat er geen credentials of lokale exports zijn toegevoegd.
4. Werk README en ROADMAP bij als gedrag, afhankelijkheden of status veranderen.
