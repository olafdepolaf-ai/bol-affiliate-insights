# TB Money Manager

Een WordPress-plugin voor [tuinenbalkon.nl](https://www.tuinenbalkon.nl) die affiliate inkomsten van Bol.com, TradeTracker en Awin inzichtelijk maakt en affiliate-linkbeheer koppelt aan ThirstyAffiliates. Ontwikkeld met AI-assistentie; wijzigingen worden door de bijdragers beoordeeld.

## Start hier als ontwikkelaar

- **Actieve code:** `tb-money-manager/`. Begin bij `tb-money-manager.php` en `src/Plugin.php`; `src/Admin/` bevat de schermen, `src/Service/` de netwerk- en scanlogica, `src/Bol/` de Bol-integratie en `src/Google/SiteKitBridge.php` de Site Kit-koppeling.
- **Status:** versie 0.3.7 bevat de veiligheids- en robuustheidsverbeteringen van 3 december 2026. De code is statisch nagekeken tegen WordPress 7.1.5; een draaitest op een WordPress-installatie ontbreekt nog. WordPress 7.2 is op die datum een release candidate.
- **Vereisten:** PHP 8.0 of nieuwer (de plugin gebruikt union types en `mixed`). De exacte WordPress-minimumversie is niet vastgesteld; test de plugin op de WordPress-versie die op de site draait.
- **Open werk:** zie [ROADMAP.md](ROADMAP.md). Daar staat ook wat nog gevalideerd moet worden.
- **Werkwijze voor bijdragers en AI-assistenten:** zie [AGENTS.md](AGENTS.md). Olaf en Mathieu werken ieder op een eigen branch, maken een pull request naar `main` en mogen hun eigen PR mergen. Een review is optioneel.
- **Lokale context voor Mathieu:** vraag de repo-beheerder bij de start om `tools/MATHIEU-OVERDRACHT.md` en de benodigde losse tools. Die bestanden zijn bewust genegeerd en staan niet op GitHub.
- **Bronnen:** credentials horen in WordPress-instellingen, niet in Git. `sitekit plugin/` is een lokale, genegeerde referentiekopie en hoort niet bij de plugin of release.

---

## Tabs & functies

### Bol.com
- **Dashboard** — kerncijfers (orders, kliks, revenue, commissie, conversie), saldo, interactieve grafiek
- **Orders** — orderrapport met datumfilter
- **Commission & Revenue** — commissie/omzetrapport
- **Promotion Methods** — koppelt Bol.com promotiedata aan ThirstyAffiliates links
- **Analyse** — top-links, hoog-klik/nul-orders, schaalcandidaten, klik-drop
- **Affiliate Links** — overzicht van alle Bol.com destination URLs in ThirstyAffiliates
- **Linkgenerator** — bouw affiliate links op via productzoekopdrachten

### TradeTracker
- **Sales** — commissie-rapport per jaar; uitbetalingspanel (openstaand, laatste betaling)
- **Kliks** — klikrapport per jaar; cacheinfo + handmatig verversen (24h TTL)
- **Rapport** — uitgebreid rapport; cacheinfo + handmatig verversen
- **Productfeed** — zoek/browse producten per campagne of feed; paginering zonder zoekwoord
- **Campagnes** — overzicht van actieve campagnes

### Awin
- **Dashboard** — transacties, commissies en grafiek per jaar
- **Instellingen** — API-token, publisher ID en verbindingstest

### Google
- Search Console en AdSense via de Site Kit-bridge; de Google-tab bevat ook een overzicht van pagina's met weinig affiliate links

### ThirstyAffiliates
- **Aanbeveling 404** — 404-links via Redirection plugin (realtime)
- **Orphaned Links** — `/aanbeveling/` links in artikelen die niet in ThirstyAffiliates staan
- **Link Scanner** — scant ThirstyAffiliates destination URLs op HTTP-fouten (404, 5xx)
- **Unmanaged Links** — affiliate links in content die niet via ThirstyAffiliates worden beheerd

### Instellingen
- **Bol.com** — API credentials, site-filter, cache, debug logging
- **TradeTracker** — API credentials en site-instellingen
- **Awin** — API-token en publisher ID

---

## Repository-structuur

```
tb-money-manager/               # Plugin (actief in WordPress)
  tb-money-manager.php          # Entry point, autoloader, constanten
  release.sh                    # Release voorbereiden + publiceren
  assets/
    bol-admin-settings.js
    tbmm-admin.css
  src/
    Plugin.php                  # Singleton, wires all services
    Installer.php               # Activation/uninstall hooks
    UpdateChecker.php           # GitHub-based auto-update
    Admin/
      MenuService.php
      ScanPage.php              # Hoofd-navigatie (tabs)
      AjaxHandlerService.php
      DashboardWidget.php
      AwinTab.php
      Awin/                    # Dashboard en instellingen
      BolTab.php
      TATab.php                 # ThirstyAffiliates + Link Scanner + Unmanaged
      TradeTrackerTab.php
      TradeTracker/            # Subtabs per functie
      GoogleTab.php
      SettingsTab.php           # Instellingen voor Bol, TradeTracker en Awin
    Service/
      AwinService.php
      LinkScanner.php
      OrphanedLinkScanner.php
      PostFinder.php
      ScanCacheService.php
      ThirstyAffiliatesService.php
      TradeTrackerService.php
      UnmanagedLinkScanner.php
    Bol/                        # Bol.com Affiliate Insights
      Admin/
        AjaxHandlerService.php
        SettingsPage.php
      AffiliateLink/
        AffiliateLinkAdapterInterface.php
        ThirstyAffiliatesAdapter.php
        NullAdapter.php
      Service/
        ApiAuthService.php
        ApiClient.php
        Logger.php
        ReportDataService.php
        SettingsService.php
      Table/
        OrdersListTable.php
        CommissionRevenueListTable.php
        PromotionMethodsListTable.php
    Google/
      SiteKitBridge.php

tools/                          # Alleen een notitie; lokale tools staan niet in de publieke repo
  README.md

archief/bol-affiliate-insights/ # Oude standalone plugin (archief)
AGENTS.md                      # Startpunt voor bijdragers en AI-assistenten
ROADMAP.md                     # Actuele status en open werk
```

---

## Installatie & updates

Updates verlopen automatisch via de GitHub Releases update-checker. WordPress detecteert nieuwe releases binnen 6 uur. Forceer via **TB Money Manager → ↻ Controleer op updates** in het admin-dashboard.

Handmatige installatie:
1. Download de zip van de laatste GitHub Release
2. WordPress admin → **Plugins → Nieuwe plugin toevoegen → Plugin uploaden**
3. Activeer de plugin
4. Ga naar **TB Money Manager → Instellingen** voor API-credentials

### Samenwerken en een release uitbrengen

Maak voor elke wijziging een eigen branch, push die naar GitHub en open een pull request naar `main`. Beschrijf kort wat er veranderde en hoe het is gecontroleerd. De maker mag de PR zelf mergen; een goedkeuring door de ander is niet vereist. Push geen gewone wijzigingen rechtstreeks naar `main`. Beiden mogen een WordPress-release verzorgen; stem af wie dat voor een versie doet.

Bereid de release op een schone werkbranch voor:

```bash
bash tb-money-manager/release.sh prepare patch
```

Het script verhoogt de pluginversie en bouwt `tb-money-manager.zip` uit door Git gevolgde pluginbestanden. Commit de gewijzigde pluginheader en zip op je branch, maak een PR en merge die na controle.

Haal daarna de nieuwste `main` op en publiceer vanaf een schone werkboom:

```bash
git switch main
git pull --ff-only origin main
bash tb-money-manager/release.sh publish
```

Dit maakt de GitHub-tag en Release met de zip als downloadbestand. Vervolgens kan WordPress de update ophalen. Een merge op `main` alleen levert nog geen WordPress-update op. Controleer vóór een ingrijpende update of de bestaande back-up van de volledige WordPress-database herstelbaar is; Git herstelt die database niet.

## Databaseback-ups

TB Money Manager maakt drie eigen tabellen aan: `tbmm_awin_cache`, `tbmm_scan_cache` en `tbmm_unmanaged_links`. Daarin staan vooral opnieuw op te bouwen API-cache en scanresultaten. Credentials staan in WordPress-opties en affiliate-links in de WordPress-tabellen van ThirstyAffiliates. Een aparte dagelijkse kopie van alleen de drie TB Money Manager-tabellen zou daarom geen bruikbare herstelkopie van de relevante gegevens zijn. Bewaar een back-up ook niet in dezelfde database: bij databaseverlies verdwijnt die mee.

Controleer eerst de bestaande back-ups bij Hetzner. Als die geen geschikte databaseback-up bieden, is een dagelijkse back-up van de **volledige WordPress-database** met 14 dagen bewaartermijn een zinvol uitgangspunt. Een extra wekelijkse kopie is vooral nuttig als die langer, bijvoorbeeld vier weken, wordt bewaard. Sla de kopieën buiten de database op, beperk de toegang en probeer een herstel op een testomgeving. De werkelijke databaseomvang is vanuit deze codebase niet te zien; meet die via de host of met `wp db size --tables` als WP-CLI beschikbaar is. [WordPress beschrijft back-ups en herstel](https://developer.wordpress.org/advanced-administration/security/backup/).

## Controle vóór een release

Voer PHP-lint uit op alle gewijzigde PHP-bestanden en test de plugin op een actuele WordPress-installatie met de werkelijk gebruikte versies van PHP, Site Kit, ThirstyAffiliates en Redirection. Controleer in elk geval activatie, admin-tabs, scans, CSV-export en het ophalen van Bol.com-, TradeTracker- en Awin-data. In deze repo staat geen geautomatiseerde WordPress-testomgeving; de statische controle van 3 december 2026 vervangt die draaitest niet.

---

## Bol.com API-credentials aanmaken

1. Log in op [partner.bol.com](https://partner.bol.com/)
2. Ga naar **Account → Open API**
3. Klik **Toevoegen** en kopieer Client ID + Client Secret
4. Vul in bij **TB Money Manager → Instellingen → Bol.com**

---

## License

GPLv2 or later — see [LICENSE](LICENSE).
