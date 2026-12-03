<?php
/**
 * TradeTracker FONQ/Vonk commissie-rapport
 * Gebruik: php fonq-sales-report.php <customer_id> <access_key> [site_id]
 */

$customer_id = $argv[1] ?? null;
$access_key  = $argv[2] ?? null;
$force_site  = $argv[3] ?? null;

if ( ! $customer_id || ! $access_key ) {
	echo "Gebruik: php fonq-sales-report.php <customer_id> <access_key>\n";
	exit( 1 );
}

const TT_WSDL = 'https://ws.tradetracker.com/soap/affiliate?wsdl';

// ── SOAP verbinding ──────────────────────────────────────────────────────────
echo "Verbinden met TradeTracker API...\n";
try {
	$client = new SoapClient( TT_WSDL, [
		'compression' => SOAP_COMPRESSION_ACCEPT | SOAP_COMPRESSION_GZIP,
		'cache_wsdl'  => WSDL_CACHE_BOTH,
		'trace'       => false,
	] );
	$client->authenticate( (int) $customer_id, $access_key, false, 'nl_NL', false );
} catch ( Exception $e ) {
	echo "Authenticatie mislukt: " . $e->getMessage() . "\n";
	exit( 1 );
}
echo "Verbonden.\n\n";

// ── Site ID bepalen ──────────────────────────────────────────────────────────
if ( $force_site ) {
	$site_id = $force_site;
} else {
	$raw_sites = $client->getAffiliateSites();
	$sites     = is_array( $raw_sites ) ? $raw_sites : ( $raw_sites ? [ $raw_sites ] : [] );

	if ( empty( $sites ) ) {
		echo "Geen affiliate sites gevonden.\n";
		exit( 1 );
	}
	if ( count( $sites ) === 1 ) {
		$site_id = $sites[0]->ID;
		echo "Site: {$sites[0]->name} (ID: {$site_id})\n\n";
	} else {
		echo "Meerdere sites gevonden:\n";
		foreach ( $sites as $s ) {
			echo "  {$s->ID}: {$s->name}\n";
		}
		echo "\nGeef site-ID als derde argument mee.\n";
		exit( 0 );
	}
}

// ── Data ophalen per jaar ────────────────────────────────────────────────────
$current_year = (int) date( 'Y' );
$start_year   = 2019;
$filter_words = [ 'fonq', 'vonk' ];

$aggregated        = [];
$by_year           = [];
$all_campaigns     = [];
$total_scanned     = 0;
$total_fonq        = 0;

for ( $year = $start_year; $year <= $current_year; $year++ ) {
	echo "Ophalen {$year}... ";

	$filter                       = new stdClass();
	$filter->transactionType      = 'sale';
	$filter->registrationDateFrom = sprintf( '%04d-01-01T00:00:00', $year );
	$filter->registrationDateTo   = sprintf( '%04d-12-31T23:59:59', $year );
	$filter->limit                = 500;
	$filter->sort                 = 'registrationDate';
	$filter->sortDirection        = 'descending';

	try {
		$raw          = $client->getConversionTransactions( $site_id, $filter );
		$transactions = is_array( $raw ) ? $raw : ( $raw ? [ $raw ] : [] );
	} catch ( Exception $e ) {
		echo "Fout: " . $e->getMessage() . "\n";
		continue;
	}

	$year_total = count( $transactions );
	$year_fonq  = 0;
	$total_scanned += $year_total;

	foreach ( $transactions as $t ) {
		$campaign_name = (string) ( $t->campaign->name ?? '' );
		$product_name  = (string) ( $t->campaignProduct->name ?? '' );
		$description   = (string) ( $t->description ?? '' );

		// Bijhoud alle campagnenamen voor debug
		if ( $campaign_name ) {
			$all_campaigns[ $campaign_name ] = true;
		}

		// FONQ/Vonk filter
		$haystack = strtolower( $campaign_name . ' ' . $product_name . ' ' . $description );
		$is_fonq  = false;
		foreach ( $filter_words as $w ) {
			if ( strpos( $haystack, $w ) !== false ) {
				$is_fonq = true;
				break;
			}
		}
		if ( ! $is_fonq ) {
			continue;
		}

		$year_fonq++;
		$total_fonq++;

		$commission = (float) ( $t->commission ?? 0 );
		$amount     = (float) ( $t->orderAmount ?? 0 );
		$reference  = (string) ( $t->reference ?? '' );
		$status     = (string) ( $t->transactionStatus ?? '' );
		$date       = substr( (string) ( $t->registrationDate ?? '' ), 0, 10 );
		$yr         = (int) substr( $date, 0, 4 );

		// Groepeer primair op reference (bevat de affiliate link slug/subid),
		// fallback op productnaam, dan 'Onbekend'
		$label = $reference ?: ( $product_name && $product_name !== 'Algemeen' ? $product_name : '(geen referentie)' );

		if ( ! isset( $aggregated[ $label ] ) ) {
			$aggregated[ $label ] = [
				'label'      => $label,
				'reference'  => $reference,
				'count'      => 0,
				'commission' => 0.0,
				'amount'     => 0.0,
				'accepted'   => 0,
				'pending'    => 0,
				'rejected'   => 0,
				'years'      => [],
			];
		}

		$aggregated[ $label ]['count']++;
		$aggregated[ $label ]['commission'] += $commission;
		$aggregated[ $label ]['amount']     += $amount;
		$aggregated[ $label ]['years'][]     = $yr;

		$status_key = strtolower( $status );
		if ( isset( $aggregated[ $label ][ $status_key ] ) ) {
			$aggregated[ $label ][ $status_key ]++;
		}

		// Per-jaar aggregaat
		if ( ! isset( $by_year[ $year ] ) ) {
			$by_year[ $year ] = [ 'count' => 0, 'commission' => 0.0, 'amount' => 0.0, 'rejected' => 0 ];
		}
		$by_year[ $year ]['count']++;
		$by_year[ $year ]['commission'] += $commission;
		$by_year[ $year ]['amount']     += $amount;
		if ( strtolower( $status ) === 'rejected' ) {
			$by_year[ $year ]['rejected']++;
		}
	}

	$capped = $year_total >= 500 ? ' (⚠ limiet bereikt)' : '';
	echo "{$year_total} transacties, {$year_fonq} FONQ{$capped}\n";
}

// ── Sorteren op commissie ────────────────────────────────────────────────────
uasort( $aggregated, fn( $a, $b ) => $b['commission'] <=> $a['commission'] );

// ── Output ───────────────────────────────────────────────────────────────────
echo "\n";
echo str_repeat( '═', 90 ) . "\n";
echo "  FONQ.nl / Vonk commissie-rapport  —  " . date( 'd-m-Y H:i' ) . "\n";
echo str_repeat( '═', 90 ) . "\n";
printf( "  Gescand: %d transacties totaal | %d FONQ/Vonk\n\n", $total_scanned, $total_fonq );

if ( empty( $by_year ) ) {
	echo "Geen FONQ/Vonk transacties gevonden.\n\n";
	echo "Gevonden campagnenamen:\n";
	foreach ( array_keys( $all_campaigns ) as $cn ) {
		echo "  - {$cn}\n";
	}
	exit( 0 );
}

// ── Jaar-voor-jaar overzicht ─────────────────────────────────────────────────
echo "  Jaar-voor-jaar overzicht:\n\n";
printf( "  %-6s %8s %12s %12s  %s\n", 'Jaar', 'Orders', 'Commissie', 'Omzet', 'Afgewezen' );
echo '  ' . str_repeat( '─', 54 ) . "\n";

$tot_comm  = 0.0;
$tot_amt   = 0.0;
$tot_count = 0;

ksort( $by_year );
foreach ( $by_year as $yr => $d ) {
	printf( "  %-6d %8d %12s %12s  %s\n",
		$yr,
		$d['count'],
		'€' . number_format( $d['commission'], 2, ',', '.' ),
		'€' . number_format( $d['amount'], 2, ',', '.' ),
		$d['rejected'] > 0 ? $d['rejected'] . ' afgewezen' : ''
	);
	$tot_comm  += $d['commission'];
	$tot_amt   += $d['amount'];
	$tot_count += $d['count'];
}

echo '  ' . str_repeat( '─', 54 ) . "\n";
printf( "  %-6s %8d %12s %12s\n",
	'Totaal',
	$tot_count,
	'€' . number_format( $tot_comm, 2, ',', '.' ),
	'€' . number_format( $tot_amt, 2, ',', '.' )
);

// ── Uitsplitsing per referentie ──────────────────────────────────────────────
uasort( $aggregated, fn( $a, $b ) => $b['commission'] <=> $a['commission'] );

echo "\n  Uitsplitsing per referentie (gesorteerd op commissie):\n\n";

$w1 = 38; $w2 = 8; $w3 = 11; $w4 = 11;
printf( "  %-{$w1}s %{$w2}s %{$w3}s %{$w4}s  Jaren\n", 'Referentie', 'Orders', 'Commissie', 'Omzet' );
echo '  ' . str_repeat( '─', $w1 + $w2 + $w3 + $w4 + 10 ) . "\n";

foreach ( $aggregated as $item ) {
	$label = strlen( $item['label'] ) > $w1
		? substr( $item['label'], 0, $w1 - 3 ) . '...'
		: $item['label'];

	$years      = array_unique( $item['years'] );
	sort( $years );
	$year_range = count( $years ) === 1
		? (string) $years[0]
		: $years[0] . '–' . end( $years );

	$flags = [];
	if ( $item['rejected'] > 0 ) $flags[] = $item['rejected'] . '✗';
	if ( $item['pending']  > 0 ) $flags[] = $item['pending']  . '?';

	printf( "  %-{$w1}s %{$w2}d %{$w3}s %{$w4}s  %s%s\n",
		$label,
		$item['count'],
		'€' . number_format( $item['commission'], 2, ',', '.' ),
		'€' . number_format( $item['amount'], 2, ',', '.' ),
		$year_range,
		$flags ? '  (' . implode( ' ', $flags ) . ')' : ''
	);
}

echo '  ' . str_repeat( '─', $w1 + $w2 + $w3 + $w4 + 10 ) . "\n";
printf( "  %-{$w1}s %{$w2}d %{$w3}s %{$w4}s\n",
	'TOTAAL',
	$tot_count,
	'€' . number_format( $tot_comm, 2, ',', '.' ),
	'€' . number_format( $tot_amt, 2, ',', '.' )
);
echo "\n";
