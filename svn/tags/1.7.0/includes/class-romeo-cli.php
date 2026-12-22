<?php
/**
 * Romeo Redirect Manager WP-CLI Commands
 *
 * Provides command-line redirect operations, testing, chain auditing,
 * and automated import/export for CI/CD and deployment workflows.
 *
 * @package Romeo_Redirect_Manager
 */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	return;
}

class Romerema_CLI {

	private static $option_key = 'romeo_redirect_manager_rules';

	/**
	 * List all configured redirect rules.
	 *
	 * ## OPTIONS
	 *
	 * [--format=<format>]
	 * : Render output format.
	 * ---
	 * default: table
	 * options:
	 *   - table
	 *   - csv
	 *   - json
	 *   - count
	 *   - ids
	 * ---
	 *
	 * [--search=<search>]
	 * : Filter rules by slug or target.
	 *
	 * ## EXAMPLES
	 *
	 *     wp romeo list
	 *     wp romeo list --format=json
	 *     wp romeo list --search=blog
	 */
	public function list( $args, $assoc_args ) {
		$rules  = get_option( self::$option_key, array() );
		$search = isset( $assoc_args['search'] ) ? strtolower( trim( $assoc_args['search'] ) ) : '';

		$items = array();
		foreach ( $rules as $r ) {
			if ( ! empty( $search ) ) {
				$slug_match   = isset( $r['slug'] ) && false !== strpos( strtolower( $r['slug'] ), $search );
				$target_match = isset( $r['target'] ) && false !== strpos( strtolower( (string) $r['target'] ), $search );
				if ( ! $slug_match && ! $target_match ) {
					continue;
				}
			}

			$items[] = array(
				'id'       => isset( $r['id'] ) ? $r['id'] : '',
				'slug'     => isset( $r['slug'] ) ? '/' . $r['slug'] : '',
				'target'   => isset( $r['target'] ) ? $r['target'] : ( isset( $r['target_url'] ) ? $r['target_url'] : '' ),
				'code'     => isset( $r['code'] ) ? $r['code'] : 301,
				'type'     => isset( $r['type'] ) ? $r['type'] : 'url',
				'override' => ! empty( $r['override'] ) ? 'yes' : 'no',
				'hits'     => isset( $r['hits'] ) ? $r['hits'] : 0,
			);
		}

		$format = isset( $assoc_args['format'] ) ? $assoc_args['format'] : 'table';

		if ( 'count' === $format ) {
			WP_CLI::line( count( $items ) );
			return;
		}

		if ( 'ids' === $format ) {
			WP_CLI::line( implode( ' ', wp_list_pluck( $items, 'id' ) ) );
			return;
		}

		WP_CLI\Utils\format_items( $format, $items, array( 'id', 'slug', 'target', 'code', 'type', 'override', 'hits' ) );
	}

	/**
	 * Add a new redirect rule.
	 *
	 * ## OPTIONS
	 *
	 * <slug>
	 * : The source URL slug (e.g. "my-old-page").
	 *
	 * [<target>]
	 * : The destination URL or target. Optional if code is 410.
	 *
	 * [--code=<code>]
	 * : HTTP status code (301, 302, 307, 308, 410).
	 * ---
	 * default: 301
	 * ---
	 *
	 * [--type=<type>]
	 * : Target type ('url' or 'post').
	 * ---
	 * default: url
	 * options:
	 *   - url
	 *   - post
	 * ---
	 *
	 * [--override]
	 * : Enable override to bypass existing page/post collisions.
	 *
	 * ## EXAMPLES
	 *
	 *     wp romeo add old-landing https://example.com/new-landing
	 *     wp romeo add deleted-product --code=410
	 *     wp romeo add promo-page /promo --code=302 --override
	 */
	public function add( $args, $assoc_args ) {
		$slug   = untrailingslashit( trim( $args[0], '/' ) );
		$target = isset( $args[1] ) ? trim( $args[1] ) : '';
		$code   = isset( $assoc_args['code'] ) ? intval( $assoc_args['code'] ) : 301;
		$type   = isset( $assoc_args['type'] ) ? $assoc_args['type'] : 'url';
		$override = isset( $assoc_args['override'] );

		if ( empty( $slug ) ) {
			WP_CLI::error( 'Source slug cannot be empty.' );
		}

		if ( 410 !== $code && empty( $target ) ) {
			WP_CLI::error( 'Target URL is required when status code is not 410.' );
		}

		$rules = get_option( self::$option_key, array() );

		// Check for duplicate slug
		foreach ( $rules as $r ) {
			if ( strtolower( $r['slug'] ) === strtolower( $slug ) ) {
				WP_CLI::error( sprintf( 'A redirect rule for slug "/%s" already exists.', $slug ) );
			}
		}

		$new_rule = array(
			'id'       => uniqid(),
			'slug'     => $slug,
			'type'     => $type,
			'target'   => ( 'post' === $type ) ? intval( $target ) : ( empty( $target ) ? '' : esc_url_raw( $target ) ),
			'code'     => $code,
			'override' => $override ? 1 : 0,
			'hits'     => 0,
			'date'     => current_time( 'mysql' ),
		);

		$rules[] = $new_rule;
		update_option( self::$option_key, $rules );

		WP_CLI::success( sprintf( 'Created redirect for "/%s" -> "%s" (HTTP %d).', $slug, $target ? $target : '410 Gone', $code ) );
	}

	/**
	 * Delete a redirect rule by slug or ID.
	 *
	 * ## OPTIONS
	 *
	 * <slug-or-id>
	 * : The source slug or rule ID to remove.
	 *
	 * [--yes]
	 * : Confirm deletion without prompt.
	 */
	public function delete( $args, $assoc_args ) {
		$target = trim( $args[0], '/' );
		$rules  = get_option( self::$option_key, array() );

		$found_key = null;
		foreach ( $rules as $key => $r ) {
			if ( ( isset( $r['id'] ) && $r['id'] === $target ) || strtolower( $r['slug'] ) === strtolower( $target ) ) {
				$found_key = $key;
				break;
			}
		}

		if ( null === $found_key ) {
			WP_CLI::error( sprintf( 'No redirect found matching slug or ID "%s".', $target ) );
		}

		WP_CLI::confirm( sprintf( 'Are you sure you want to delete redirect rule "/%s"?', $rules[ $found_key ]['slug'] ), $assoc_args );

		array_splice( $rules, $found_key, 1 );
		update_option( self::$option_key, $rules );

		WP_CLI::success( sprintf( 'Deleted redirect rule "%s".', $target ) );
	}

	/**
	 * Test a URL against redirect rules and print execution trace.
	 *
	 * ## OPTIONS
	 *
	 * <url>
	 * : The URL or path to test (e.g. "/old-page" or "https://example.com/item").
	 *
	 * ## EXAMPLES
	 *
	 *     wp romeo test /old-page
	 *     wp romeo test https://example.com/product-catalog
	 */
	public function test( $args, $assoc_args ) {
		require_once dirname( __FILE__ ) . '/class-romeo-tester.php';
		$result = Romerema_Tester::test_url( $args[0] );

		if ( empty( $result['success'] ) ) {
			WP_CLI::error( isset( $result['message'] ) ? $result['message'] : 'Testing failed.' );
		}

		WP_CLI::line( WP_CLI::colorize( '%G== Redirect Evaluation Trace ==%n' ) );
		foreach ( $result['steps'] as $step ) {
			$type_color = '%B';
			if ( 'warning' === $step['type'] ) {
				$type_color = '%Y';
			} elseif ( 'danger' === $step['type'] ) {
				$type_color = '%R';
			} elseif ( 'success' === $step['type'] ) {
				$type_color = '%G';
			}
			WP_CLI::line( WP_CLI::colorize( "{$type_color}[Step {$step['step']}: {$step['title']}]%n " . $step['details'] ) );
		}

		WP_CLI::line( '----------------------------------------' );
		WP_CLI::line( WP_CLI::colorize( "%CVerdict:%n " . $result['verdict_label'] ) );
		WP_CLI::line( WP_CLI::colorize( "%CFinal HTTP Code:%n " . $result['final_status_code'] ) );
		if ( ! empty( $result['final_url'] ) ) {
			WP_CLI::line( WP_CLI::colorize( "%CFinal Destination:%n " . $result['final_url'] ) );
		}
	}

	/**
	 * Audit redirect chains (A -> B -> C) and circular loops, with optional auto-flattening.
	 *
	 * ## OPTIONS
	 *
	 * [--flatten]
	 * : Automatically flatten all detected chains to their terminal targets.
	 *
	 * [--yes]
	 * : Skip confirmation prompt when flattening.
	 *
	 * ## EXAMPLES
	 *
	 *     wp romeo chains
	 *     wp romeo chains --flatten --yes
	 */
	public function chains( $args, $assoc_args ) {
		require_once dirname( __FILE__ ) . '/class-romeo-chain-detector.php';
		$audit = Romerema_Chain_Detector::audit_all_rules();

		WP_CLI::line( sprintf( 'Audited %d total rules: %d chains, %d loops detected.',
			$audit['summary']['total_rules'],
			$audit['summary']['chains_count'],
			$audit['summary']['loops_count']
		) );

		if ( ! empty( $audit['loops'] ) ) {
			WP_CLI::line( WP_CLI::colorize( '%R=== Circular Loops Detected ===%n' ) );
			foreach ( $audit['loops'] as $loop ) {
				$path_str = implode( ' -> ', wp_list_pluck( $loop['hops'], 'slug' ) );
				WP_CLI::line( WP_CLI::colorize( "%R[LOOP]%n /{$loop['source']}: {$path_str}" ) );
			}
		}

		if ( ! empty( $audit['chains'] ) ) {
			WP_CLI::line( WP_CLI::colorize( '%Y=== Redirect Chains Detected ===%n' ) );
			$table_data = array();
			foreach ( $audit['chains'] as $chain ) {
				$hops_display = '/' . implode( ' -> /', wp_list_pluck( $chain['hops'], 'slug' ) ) . ' -> ' . $chain['terminal_target'];
				$table_data[] = array(
					'source'          => '/' . $chain['source'],
					'hops'            => $chain['hop_count'],
					'trace'           => $hops_display,
					'terminal_target' => $chain['terminal_target'],
				);
			}
			WP_CLI\Utils\format_items( 'table', $table_data, array( 'source', 'hops', 'trace', 'terminal_target' ) );
		} else {
			WP_CLI::success( 'No redirect chains found! All redirects resolve cleanly in 1 hop.' );
		}

		if ( isset( $assoc_args['flatten'] ) && ! empty( $audit['chains'] ) ) {
			WP_CLI::confirm( sprintf( 'Flatten %d chains directly to their terminal targets?', count( $audit['chains'] ) ), $assoc_args );
			$flatten_res = Romerema_Chain_Detector::flatten_all_chains();
			WP_CLI::success( sprintf( 'Successfully flattened %d redirect chains!', $flatten_res['flattened_count'] ) );
		}
	}

	/**
	 * Export redirects to a CSV or JSON file.
	 *
	 * ## OPTIONS
	 *
	 * [<file>]
	 * : File path to write export data to. If omitted, prints to STDOUT.
	 *
	 * [--format=<format>]
	 * : Output format ('csv' or 'json').
	 * ---
	 * default: csv
	 * options:
	 *   - csv
	 *   - json
	 * ---
	 *
	 * ## EXAMPLES
	 *
	 *     wp romeo export redirects.csv
	 *     wp romeo export redirects.json --format=json
	 */
	public function export( $args, $assoc_args ) {
		$file   = isset( $args[0] ) ? $args[0] : null;
		$format = isset( $assoc_args['format'] ) ? $assoc_args['format'] : 'csv';
		$rules  = get_option( self::$option_key, array() );

		if ( 'json' === $format ) {
			$output = wp_json_encode( $rules, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );
		} else {
			$out = fopen( 'php://temp', 'r+' );
			fputcsv( $out, array( 'slug', 'target', 'code', 'type', 'override', 'hits', 'date' ) );
			foreach ( $rules as $r ) {
				fputcsv( $out, array(
					isset( $r['slug'] ) ? $r['slug'] : '',
					isset( $r['target'] ) ? $r['target'] : ( isset( $r['target_url'] ) ? $r['target_url'] : '' ),
					isset( $r['code'] ) ? $r['code'] : 301,
					isset( $r['type'] ) ? $r['type'] : 'url',
					! empty( $r['override'] ) ? 1 : 0,
					isset( $r['hits'] ) ? $r['hits'] : 0,
					isset( $r['date'] ) ? $r['date'] : '',
				) );
			}
			rewind( $out );
			$output = stream_get_contents( $out );
			fclose( $out );
		}

		if ( $file ) {
			// phpcs:ignore WordPress.WP.AlternativeFileSystem
			if ( false === file_put_contents( $file, $output ) ) {
				WP_CLI::error( "Failed to write output to file: {$file}" );
			}
			WP_CLI::success( sprintf( 'Exported %d redirects to %s', count( $rules ), $file ) );
		} else {
			WP_CLI::line( $output );
		}
	}

	/**
	 * Import redirects from a CSV or JSON file.
	 *
	 * ## OPTIONS
	 *
	 * <file>
	 * : Path to the CSV or JSON file to import.
	 *
	 * [--mode=<mode>]
	 * : Import mode ('merge' or 'overwrite').
	 * ---
	 * default: merge
	 * options:
	 *   - merge
	 *   - overwrite
	 * ---
	 *
	 * [--update-existing]
	 * : In merge mode, update conflicting existing rules with new targets.
	 *
	 * ## EXAMPLES
	 *
	 *     wp romeo import redirects.csv
	 *     wp romeo import relaunch.csv --update-existing
	 *     wp romeo import fresh.json --mode=overwrite
	 */
	public function import( $args, $assoc_args ) {
		$file = $args[0];
		if ( ! file_exists( $file ) || ! is_readable( $file ) ) {
			WP_CLI::error( "File does not exist or is not readable: {$file}" );
		}

		$content = file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFileSystem
		$ext     = strtolower( pathinfo( $file, PATHINFO_EXTENSION ) );
		$items   = array();

		if ( 'json' === $ext || ( '{' === substr( trim( $content ), 0, 1 ) || '[' === substr( trim( $content ), 0, 1 ) ) ) {
			$items = json_decode( $content, true );
			if ( ! is_array( $items ) ) {
				WP_CLI::error( 'Invalid JSON data in import file.' );
			}
		} else {
			// Parse CSV
			$handle = fopen( $file, 'r' );
			if ( false === $handle ) {
				WP_CLI::error( 'Unable to open CSV file.' );
			}
			$header = fgetcsv( $handle );
			if ( ! $header ) {
				WP_CLI::error( 'Empty CSV file.' );
			}

			$header_map = array();
			foreach ( $header as $idx => $col_name ) {
				$col_clean = strtolower( trim( $col_name ) );
				if ( in_array( $col_clean, array( 'slug', 'source', 'old_url', 'from', 'url' ), true ) ) {
					$header_map['slug'] = $idx;
				} elseif ( in_array( $col_clean, array( 'target', 'destination', 'new_url', 'to', 'redirect' ), true ) ) {
					$header_map['target'] = $idx;
				} elseif ( in_array( $col_clean, array( 'code', 'status', 'http_code', 'redirect_type' ), true ) ) {
					$header_map['code'] = $idx;
				} elseif ( in_array( $col_clean, array( 'type' ), true ) ) {
					$header_map['type'] = $idx;
				} elseif ( in_array( $col_clean, array( 'override' ), true ) ) {
					$header_map['override'] = $idx;
				}
			}

			if ( ! isset( $header_map['slug'] ) ) {
				WP_CLI::error( 'CSV must have a "slug", "source", or "old_url" column.' );
			}

			while ( ( $row = fgetcsv( $handle ) ) !== false ) {
				$slug = isset( $header_map['slug'], $row[ $header_map['slug'] ] ) ? trim( $row[ $header_map['slug'] ] ) : '';
				if ( empty( $slug ) ) {
					continue;
				}
				$slug = untrailingslashit( trim( $slug, '/' ) );

				$target = isset( $header_map['target'], $row[ $header_map['target'] ] ) ? trim( $row[ $header_map['target'] ] ) : '';
				$code   = isset( $header_map['code'], $row[ $header_map['code'] ] ) ? intval( $row[ $header_map['code'] ] ) : 301;
				$type   = isset( $header_map['type'], $row[ $header_map['type'] ] ) ? trim( $row[ $header_map['type'] ] ) : 'url';
				$override = isset( $header_map['override'], $row[ $header_map['override'] ] ) ? intval( $row[ $header_map['override'] ] ) : 0;

				$items[] = array(
					'id'       => uniqid(),
					'slug'     => $slug,
					'target'   => $target,
					'code'     => $code ? $code : 301,
					'type'     => $type ? $type : 'url',
					'override' => $override ? 1 : 0,
					'hits'     => 0,
					'date'     => current_time( 'mysql' ),
				);
			}
			fclose( $handle );
		}

		$mode            = isset( $assoc_args['mode'] ) ? $assoc_args['mode'] : 'merge';
		$update_existing = isset( $assoc_args['update-existing'] );

		$current_rules = get_option( self::$option_key, array() );
		$added   = 0;
		$updated = 0;
		$skipped = 0;

		if ( 'overwrite' === $mode ) {
			update_option( self::$option_key, $items );
			WP_CLI::success( sprintf( 'Overwrote redirects with %d items from file.', count( $items ) ) );
			return;
		}

		$rules_map = array();
		foreach ( $current_rules as $key => $r ) {
			$rules_map[ strtolower( $r['slug'] ) ] = $key;
		}

		foreach ( $items as $new_rule ) {
			$norm_slug = strtolower( $new_rule['slug'] );
			if ( isset( $rules_map[ $norm_slug ] ) ) {
				if ( $update_existing ) {
					$idx = $rules_map[ $norm_slug ];
					$new_rule['id']   = $current_rules[ $idx ]['id'];
					$new_rule['hits'] = isset( $current_rules[ $idx ]['hits'] ) ? $current_rules[ $idx ]['hits'] : 0;
					$current_rules[ $idx ] = $new_rule;
					$updated++;
				} else {
					$skipped++;
				}
			} else {
				$current_rules[] = $new_rule;
				$rules_map[ $norm_slug ] = count( $current_rules ) - 1;
				$added++;
			}
		}

		update_option( self::$option_key, $current_rules );
		WP_CLI::success( sprintf( 'Import complete: %d added, %d updated, %d skipped duplicates.', $added, $updated, $skipped ) );
	}

	/**
	 * Inspect or manage 404 logs.
	 *
	 * ## OPTIONS
	 *
	 * [--clear]
	 * : Truncate the 404 log table.
	 *
	 * [--prune=<days>]
	 * : Prune 404 logs older than specified days (default: 30).
	 *
	 * [--limit=<n>]
	 * : Number of top 404 URLs to display.
	 * ---
	 * default: 20
	 * ---
	 *
	 * ## EXAMPLES
	 *
	 *     wp romeo log-404
	 *     wp romeo log-404 --limit=50
	 *     wp romeo log-404 --prune=14
	 *     wp romeo log-404 --clear
	 */
	public function log_404( $args, $assoc_args ) {
		require_once dirname( __FILE__ ) . '/class-romeo-404-logger.php';

		if ( isset( $assoc_args['clear'] ) ) {
			WP_CLI::confirm( 'Are you sure you want to clear all 404 logs?', $assoc_args );
			Romerema_404_Logger::clear_all_logs();
			WP_CLI::success( 'Cleared all 404 logs.' );
			return;
		}

		if ( isset( $assoc_args['prune'] ) ) {
			$days    = intval( $assoc_args['prune'] );
			$deleted = Romerema_404_Logger::prune_logs( $days );
			WP_CLI::success( sprintf( 'Pruned %d 404 log records older than %d days.', $deleted, $days ) );
			return;
		}

		$limit = isset( $assoc_args['limit'] ) ? intval( $assoc_args['limit'] ) : 20;
		$logs  = Romerema_404_Logger::get_logs( array(
			'per_page' => $limit,
			'orderby'  => 'hit_count',
			'order'    => 'DESC',
		) );

		WP_CLI::line( sprintf( 'Total logged 404 URLs: %d. Showing top %d by hits:', $logs['total'], count( $logs['items'] ) ) );
		WP_CLI\Utils\format_items( 'table', $logs['items'], array( 'id', 'url', 'hit_count', 'last_seen', 'first_seen' ) );
	}
}

WP_CLI::add_command( 'romeo', 'Romerema_CLI' );
