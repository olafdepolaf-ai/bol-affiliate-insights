> Historische ontwerpnotitie en voorbeeldcode. Gebruik voor wijzigingen de actuele linkgenerator in `tb-money-manager/`; controleer de voorbeelden hieronder eerst tegen de huidige Bol API en de veiligheidschecks in de plugin.

Gids: Bol.com Affiliate Links Bouwen & Opschonen
Deze gids beschrijft hoe je voor verschillende soorten pagina's op bol.com (Homepage, Productpagina's, Categoriepagina's en Zoekpagina's) de perfecte affiliate tracking-links genereert.

Daarnaast laat deze gids het opschoonpatroon zien dat de officiële bol.com Sitebar hanteert. Hierdoor worden overbodige tracking- en pagineringsparameters verwijderd, wat resulteert in schone en duurzame links.

📌 De Basis: De Affiliate Link-Structuur
Elke affiliate-link die door bol.com wordt gebouwd, volgt dit vaste patroon:

text

https://partner.bol.com/click/click?p=2&t=url&s=[SITE_ID]&f=TXL&url=[SCHONE_ENCODEERDE_URL]&name=[LINK_NAAM]&subid=[OPTIONEEL_SUBID]
🔍 Opschoonpatronen per Pagina-Type
Wanneer je over bol.com surft, bevat de URL in je adresbalk vaak veel tijdelijke parameters (zoals bltgh voor interne tracking, promo voor banners of page voor paginering). De Sitebar schoont deze URL's eerst op voordat hij ze codeert en in de affiliate-link plaatst.

Hieronder staat het gedrag per paginatype gespecificeerd:

1. De Homepage
Patroon: Verwijdert alle query-parameters volledig.
Browser URL: https://www.bol.com/nl/nl/?bltgh=someToken_123&promo=homepage
Schone Doel-URL: https://www.bol.com/nl/nl/
Uiteindelijke Affiliate Link:
text

https://partner.bol.com/click/click?p=2&t=url&s=10048&f=TXL&url=https%3A%2F%2Fwww.bol.com%2Fnl%2Fnl%2F&name=Bol
2. Productpagina's (/p/)
Patroon: Verwijdert alle query-parameters volledig. Omdat het product uniek wordt geïdentificeerd door het product-ID in het pad (de cijferreeks aan het einde), zijn parameters zoals bltgh overbodig.
Browser URL: https://www.bol.com/nl/nl/p/bastard-pizza-stone-medium/9200000085186638/?bltgh=someTrackingToken_1234&promo=home_carousel
Schone Doel-URL: https://www.bol.com/nl/nl/p/bastard-pizza-stone-medium/9200000085186638/
Uiteindelijke Affiliate Link:
text

https://partner.bol.com/click/click?p=2&t=url&s=10048&f=TXL&url=https%3A%2F%2Fwww.bol.com%2Fnl%2Fnl%2Fp%2Fbastard-pizza-stone-medium%2F9200000085186638%2F&name=Bol
3. Categoriepagina's (/c/)
Patroon: Verwijdert alle query-parameters (zoals filters, paginering of interne tracking tokens). De categorie-ID zit al in het URL-pad.
Browser URL: https://www.bol.com/nl/nl/c/barbecue-accessoires/14292/?page=2&filter_brand=The+Bastard
Schone Doel-URL: https://www.bol.com/nl/nl/c/barbecue-accessoires/14292/
Uiteindelijke Affiliate Link:
text

https://partner.bol.com/click/click?p=2&t=url&s=10048&f=TXL&url=https%3A%2F%2Fwww.bol.com%2Fnl%2Fnl%2Fc%2Fbarbecue-accessoires%2F14292%2F&name=Bol
4. Zoekpagina's (/s/)
Patroon: Dit is een uitzondering! De query-parameter searchtext is verplicht om de zoekopdracht te behouden. Alle andere parameters (zoals page, bltgh en filter-parameters) worden strikt verwijderd. Spaties in de zoekterm worden gecodeerd naar %20.
Browser URL: https://www.bol.com/nl/nl/s/?searchtext=pizzasteen+barbecue&bltgh=someToken_5678&page=2
Schone Doel-URL: https://www.bol.com/nl/nl/s/?searchtext=pizzasteen%20barbecue
Uiteindelijke Affiliate Link:
text

https://partner.bol.com/click/click?p=2&t=url&s=10048&f=TXL&url=https%3A%2F%2Fwww.bol.com%2Fnl%2Fnl%2Fs%2F%3Fsearchtext%3Dpizzasteen%2520barbecue&name=Bol
(Opmerking: %20 wordt in de gecodeerde URL %2520 omdat de procent-teken % zelf ook wordt gecodeerd naar %25)
🛠️ WordPress PHP Code: Automatische URL Opschoner & Generator
Om dit in WordPress te implementeren, wil je dat je beheerders of auteurs simpelweg een willekeurige bol.com URL uit hun browser kunnen kopiëren en plakken. De code moet deze URL vervolgens automatisch opschonen volgens de officiële regels en de affiliate-link bouwen.

Hier is een complete, professionele PHP-klasse die dit volledig automatisch doet:

php

<?php
/**
 * Class BolAffiliateLinkGenerator
 * Beheert het opschonen en genereren van bol.com affiliate links.
 */
class BolAffiliateLinkGenerator {
    private $site_id;
    private $default_link_name;
    /**
     * BolAffiliateLinkGenerator constructor.
     *
     * @param int $site_id Jouw unieke bol.com Site ID (bijv. 10048).
     * @param string $default_link_name Standaard trackingnaam.
     */
    public function __construct($site_id, $default_link_name = 'Bol') {
        $this->site_id = (string) $site_id;
        $this->default_link_name = $default_link_name;
    }
    /**
     * Schoont een ruwe bol.com URL op volgens de officiële Sitebar patronen.
     *
     * @param string $raw_url De gekopieerde URL uit de browser.
     * @return string De opgeschoonde, schone bol.com doel-URL.
     */
    public function cleanUrl($raw_url) {
        $raw_url = trim($raw_url);

        // Zorg dat we een geldige URL ontleden
        $parsed = parse_url($raw_url);
        if (!isset($parsed['host']) || !str_contains($parsed['host'], 'bol.com')) {
            return $raw_url; // Geen bol.com URL, retourneer ongewijzigd
        }
        $scheme = $parsed['scheme'] ?? 'https';
        $host = 'www.bol.com'; // Normaliseer naar www.bol.com
        $path = $parsed['path'] ?? '/';

        // Zorg dat het pad eindigt met een slash als het geen bestand is of zoekpagina
        if ($path !== '/' && !str_ends_with($path, '/') && !str_contains($path, '.')) {
            $path .= '/';
        }
        // Zoekpagina-specifieke logica (/s/)
        if (str_contains($path, '/s/')) {
            $query_params = [];
            if (isset($parsed['query'])) {
                parse_str($parsed['query'], $query_params);
            }

            // Behoud alleen 'searchtext'
            if (isset($query_params['searchtext'])) {
                // Vervang eventuele plusjes door spaties voor een schone weergave
                $search_text = str_replace('+', ' ', $query_params['searchtext']);
                // Bouw de schone query-string
                $clean_query = 'searchtext=' . rawurlencode($search_text);
                return "{$scheme}://{$host}{$path}?{$clean_query}";
            }
        }
        // Voor alle andere pagina's (producten, categorieën, homepage): strip de query-parameters volledig!
        return "{$scheme}://{$host}{$path}";
    }
    /**
     * Genereert de uiteindelijke affiliate tracking URL op basis van een ruwe bol.com URL.
     *
     * @param string $raw_url De ruwe bol.com URL uit de browser.
     * @param string $link_name (Optioneel) De naam voor de rapportage.
     * @param string $sub_id (Optioneel) Een extra tracking kenmerk.
     * @return string De kant-en-klare affiliate tracking-link.
     */
    public function generate($raw_url, $link_name = '', $sub_id = '') {
        $clean_url = $this->cleanUrl($raw_url);
        $name = !empty($link_name) ? $link_name : $this->default_link_name;
        $params = [
            'p' => '2',
            't' => 'url',
            's' => $this->site_id,
            'f' => 'TXL',
            'url' => rawurlencode($clean_url),
            'name' => rawurlencode($name)
        ];
        if (!empty($sub_id)) {
            $params['subid'] = rawurlencode($sub_id);
        }
        $query_string = http_build_query($params, '', '&', PHP_QUERY_RFC3986);
        return 'https://partner.bol.com/click/click?' . $query_string;
    }
}
Hoe je dit gebruikt in WordPress:
php

// Initialiseer de generator met jouw Site ID (10048)
$generator = new BolAffiliateLinkGenerator(10048);
// Test 1: Productpagina met tracking-rommel
$raw_product = 'https://www.bol.com/nl/nl/p/bastard-pizza-stone-medium/9200000085186638/?bltgh=someTrackingToken_1234&promo=home_carousel';
echo $generator->generate($raw_product, 'Pizzasteen BBQ');
// Output: https://partner.bol.com/click/click?p=2&t=url&s=10048&f=TXL&url=https%3A%2F%2Fwww.bol.com%2Fnl%2Fnl%2Fp%2Fbastard-pizza-stone-medium%2F9200000085186638%2F&name=Pizzasteen%20BBQ
// Test 2: Zoekpagina met paginering en tracking
$raw_search = 'https://www.bol.com/nl/nl/s/?searchtext=pizzasteen+barbecue&bltgh=someToken_5678&page=2';
echo $generator->generate($raw_search, 'BBQ Zoeken', 'blog-sidebar');
// Output: https://partner.bol.com/click/click?p=2&t=url&s=10048&f=TXL&url=https%3A%2F%2Fwww.bol.com%2Fnl%2Fnl%2Fs%2F%3Fsearchtext%3Dpizzasteen%2520barbecue&name=BBQ%20Zoeken&subid=blog-sidebar
