<?php

namespace TuinenBalkon\TBMoneyManager\Service;

class ScanCacheService {

	const TABLE = 'tbmm_scan_cache';

	public function get( string $scan_key ): ?array {
		global $wpdb;

		if ( ! $this->table_exists() ) {
			return null;
		}

		$table = $wpdb->prefix . self::TABLE;

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT scanned_at, result_json FROM {$table} WHERE scan_key = %s",
				$scan_key
			)
		);

		if ( ! $row ) {
			return null;
		}

		$results = json_decode( $row->result_json, true );

		return [
			'scanned_at' => $row->scanned_at,
			'results'    => is_array( $results ) ? $results : [],
		];
	}

	public function save( string $scan_key, array $results ): string|\WP_Error {
		global $wpdb;

		$table      = $wpdb->prefix . self::TABLE;
		$scanned_at = current_time( 'mysql' );
		$json       = wp_json_encode( $results );
		if ( false === $json ) {
			return new \WP_Error( 'scan_cache_encode_error', __( 'Scanresultaten konden niet worden gecodeerd.', 'tbmm' ) );
		}

		$saved = $wpdb->replace(
			$table,
			[
				'scan_key'    => $scan_key,
				'scanned_at'  => $scanned_at,
				'result_json' => $json,
			],
			[ '%s', '%s', '%s' ]
		);
		if ( false === $saved ) {
			return new \WP_Error( 'scan_cache_error', __( 'Scanresultaten konden niet worden opgeslagen.', 'tbmm' ) );
		}

		return $scanned_at;
	}

	private function table_exists(): bool {
		global $wpdb;
		$table = $wpdb->prefix . self::TABLE;
		return $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) === $table;
	}
}
