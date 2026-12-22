<?php
/**
 * Romeo 404 Logger
 *
 * Enterprise-grade 404 logging with URL aggregation, bot-probe pattern filtering,
 * and automated pruning to prevent database bloat at scale.
 *
 * @package Romeo_Redirect_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Romerema_404_Logger {

	/**
	 * Database schema version.
	 */
	const DB_VERSION = '1.7.0';

	/**
	 * Get the 404 log table name.
	 *
	 * @return string
	 */
	public static function get_table_name() {
		global $wpdb;
		return $wpdb->prefix . 'romeo_404_logs';
	}

	/**
	 * Create or update the 404 logs table schema.
	 */
	public static function create_table() {
		global $wpdb;

		$table_name      = self::get_table_name();
		$charset_collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$table_name} (
			id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			url VARCHAR(500) NOT NULL,
			url_hash CHAR(32) NOT NULL,
			hit_count BIGINT(20) UNSIGNED NOT NULL DEFAULT 1,
			first_seen DATETIME NOT NULL,
			last_seen DATETIME NOT NULL,
			referrer VARCHAR(500) DEFAULT '',
			user_agent VARCHAR(500) DEFAULT '',
			PRIMARY KEY  (id),
			UNIQUE KEY url_hash (url_hash),
			KEY last_seen (last_seen),
			KEY hit_count (hit_count)
		) {$charset_collate};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );
	}

	/**
	 * Ensure table exists on the fly if plugin was updated without deactivation/reactivation.
	 */
	public static function maybe_create_table() {
		global $wpdb;
		$table_name = self::get_table_name();
		static $checked = false;
		if ( $checked ) {
			return;
		}
		$checked = true;

		$db_ver = get_option( 'romeo_404_db_version', '0' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		if ( self::DB_VERSION !== $db_ver || $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table_name ) ) !== $table_name ) {
			self::create_table();
			update_option( 'romeo_404_db_version', self::DB_VERSION );
		}
	}

	/**
	 * Check if a URL matches known bot probe patterns that should be ignored.
	 *
	 * @param string $url The requested URL or path.
	 * @return bool True if probe pattern detected.
	 */
	public static function is_bot_probe( $url ) {
		if ( ! get_option( 'romeo_404_ignore_probes', '1' ) ) {
			return false;
		}

		// Built-in high-frequency vulnerability scanner & probe patterns
		$probe_regexes = array(
			'/\.(env|git|svn|hg|bzr|htaccess|htpasswd|ini|conf|cfg|bak|backup|old|save|swp|sql|tar|zip|gz|rar|log|sqlite|sqlite3|db)($|[?\/])/i',
			'/(\/\.git|\/\.svn|\/\.env|\/\.aws|\/\.docker|\/\.vscode|\/\.idea)/i',
			'/(wp-config|config\.inc|\.aws|\.docker|\.vscode|\.idea)/i',
			'/(xmlrpc\.php|wp-login\.php|wlwmanifest\.xml|readme\.html|license\.txt)/i',
			'/(phpmyadmin|pma|adminer|webdav|eval-stdin|cgis?|cgi-bin)/i',
			'/(\.php[0-9]?|\.asp[x]?|\.jsp[x]?|\.cgi|\.pl)$/i',
			'/(autodiscover|well-known\/security|solr|actuator|telescope)/i',
			'/(vendor\/phpunit|shell|alfa|wso|c99|b374k)/i',
		);

		foreach ( $probe_regexes as $pattern ) {
			if ( preg_match( $pattern, $url ) ) {
				return true;
			}
		}

		// Check custom user ignore patterns if configured
		$custom_patterns = get_option( 'romeo_404_custom_ignore_patterns', '' );
		if ( ! empty( $custom_patterns ) ) {
			$lines = explode( "\n", str_replace( "\r", '', $custom_patterns ) );
			foreach ( $lines as $line ) {
				$line = trim( $line );
				if ( ! empty( $line ) && false !== stripos( $url, $line ) ) {
					return true;
				}
			}
		}

		return false;
	}

	/**
	 * Log a 404 hit using aggregated counters.
	 *
	 * @param string $url The requested URL or URI.
	 * @param string $referrer Optional referrer.
	 * @param string $user_agent Optional user agent.
	 * @return bool True if logged, false if ignored.
	 */
	public static function log_404( $url = '', $referrer = '', $user_agent = '' ) {
		// Respect master 404 logging toggle (defaults to 1)
		if ( ! get_option( 'romeo_404_logging_enabled', '1' ) ) {
			return false;
		}

		self::maybe_create_table();

		if ( empty( $url ) ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$url = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
		}

		$url = sanitize_text_field( $url );
		if ( empty( $url ) ) {
			return false;
		}

		// Filter out bot probe noise
		if ( self::is_bot_probe( $url ) ) {
			return false;
		}

		if ( empty( $referrer ) && isset( $_SERVER['HTTP_REFERER'] ) ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$referrer = sanitize_text_field( wp_unslash( $_SERVER['HTTP_REFERER'] ) );
		}
		if ( empty( $user_agent ) && isset( $_SERVER['HTTP_USER_AGENT'] ) ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$user_agent = sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) );
		}

		// Truncate fields to schema limits
		$url_trimmed   = mb_substr( $url, 0, 500 );
		$referrer_trim = mb_substr( $referrer, 0, 500 );
		$ua_trim       = mb_substr( $user_agent, 0, 500 );
		$url_hash      = md5( strtolower( untrailingslashit( $url_trimmed ) ) );
		$now           = current_time( 'mysql' );

		global $wpdb;
		$table_name = self::get_table_name();

		// Aggregated Upsert: increment hit_count and update last_seen
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->query(
			$wpdb->prepare(
				"INSERT INTO {$table_name} (url, url_hash, hit_count, first_seen, last_seen, referrer, user_agent)
				VALUES (%s, %s, 1, %s, %s, %s, %s)
				ON DUPLICATE KEY UPDATE
					hit_count = hit_count + 1,
					last_seen = VALUES(last_seen),
					referrer = IF(VALUES(referrer) != '', VALUES(referrer), referrer),
					user_agent = IF(VALUES(user_agent) != '', VALUES(user_agent), user_agent)",
				$url_trimmed,
				$url_hash,
				$now,
				$now,
				$referrer_trim,
				$ua_trim
			)
		);

		return true;
	}

	/**
	 * Prune old logs and enforce max row limits.
	 *
	 * @param int $days Max age in days (default: 30).
	 * @param int $max_rows Max table rows (default: 10000).
	 * @return int Number of deleted rows.
	 */
	public static function prune_logs( $days = 30, $max_rows = 10000 ) {
		global $wpdb;
		$table_name = self::get_table_name();

		// Check if table exists
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		if ( $wpdb->get_var( $wpdb->prepare( "SHOW TABLES LIKE %s", $table_name ) ) !== $table_name ) {
			return 0;
		}

		$days     = max( 1, intval( $days ) );
		$max_rows = max( 100, intval( $max_rows ) );
		$deleted  = 0;

		// 1. Delete rows older than X days (aligned with WP site timezone)
		$now = current_time( 'mysql' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$del1 = $wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$table_name} WHERE last_seen < DATE_SUB(%s, INTERVAL %d DAY)",
				$now,
				$days
			)
		);
		if ( false !== $del1 ) {
			$deleted += $del1;
		}

		// 2. Enforce max row cap (remove oldest least-active rows if over capacity)
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$total_rows = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table_name}" );
		if ( $total_rows > $max_rows ) {
			$excess = $total_rows - $max_rows;
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$del2 = $wpdb->query(
				$wpdb->prepare(
					"DELETE FROM {$table_name} ORDER BY hit_count ASC, last_seen ASC LIMIT %d",
					$excess
				)
			);
			if ( false !== $del2 ) {
				$deleted += $del2;
			}
		}

		return $deleted;
	}

	/**
	 * Get paginated 404 logs.
	 *
	 * @param array $args Query arguments.
	 * @return array Array with 'items' and 'total'.
	 */
	public static function get_logs( $args = array() ) {
		self::maybe_create_table();

		global $wpdb;
		$table_name = self::get_table_name();

		$defaults = array(
			'search'   => '',
			'orderby'  => 'last_seen',
			'order'    => 'DESC',
			'page'     => 1,
			'per_page' => 25,
		);
		$r = wp_parse_args( $args, $defaults );

		$allowed_orderby = array( 'hit_count', 'last_seen', 'first_seen', 'url' );
		$orderby         = in_array( $r['orderby'], $allowed_orderby, true ) ? $r['orderby'] : 'last_seen';
		$order           = 'ASC' === strtoupper( $r['order'] ) ? 'ASC' : 'DESC';

		$offset = ( max( 1, intval( $r['page'] ) ) - 1 ) * intval( $r['per_page'] );
		$limit  = max( 1, intval( $r['per_page'] ) );

		$where = 'WHERE 1=1';
		$params = array();

		if ( ! empty( $r['search'] ) ) {
			$where .= ' AND url LIKE %s';
			$params[] = '%' . $wpdb->esc_like( $r['search'] ) . '%';
		}

		$count_sql = "SELECT COUNT(*) FROM {$table_name} {$where}";
		if ( ! empty( $params ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$total = (int) $wpdb->get_var( $wpdb->prepare( $count_sql, $params ) );
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$total = (int) $wpdb->get_var( $count_sql );
		}

		$query_sql = "SELECT * FROM {$table_name} {$where} ORDER BY {$orderby} {$order} LIMIT %d OFFSET %d";
		$params[] = $limit;
		$params[] = $offset;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$items = $wpdb->get_results( $wpdb->prepare( $query_sql, $params ), ARRAY_A );

		return array(
			'items'    => is_array( $items ) ? $items : array(),
			'total'    => $total,
			'page'     => intval( $r['page'] ),
			'per_page' => $limit,
			'pages'    => ceil( $total / $limit ),
		);
	}

	/**
	 * Clear all 404 logs.
	 *
	 * @return bool
	 */
	public static function clear_all_logs() {
		global $wpdb;
		$table_name = self::get_table_name();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return false !== $wpdb->query( "TRUNCATE TABLE {$table_name}" );
	}

	/**
	 * Delete a single log row by ID.
	 *
	 * @param int $id Row ID.
	 * @return bool
	 */
	public static function delete_log( $id ) {
		global $wpdb;
		$table_name = self::get_table_name();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return false !== $wpdb->delete( $table_name, array( 'id' => intval( $id ) ), array( '%d' ) );
	}
}
