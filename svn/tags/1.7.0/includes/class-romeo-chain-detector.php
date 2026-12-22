<?php
/**
 * Romeo Chain and Loop Detector
 *
 * Scans internal redirect rules for multi-hop redirect chains (A -> B -> C)
 * and circular loops (A -> B -> A), and provides one-click flattening.
 *
 * @package Romeo_Redirect_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Romerema_Chain_Detector {

	private static $option_key = 'romeo_redirect_manager_rules';

	/**
	 * Normalize a slug or URL path for consistent matching.
	 *
	 * @param string $path
	 * @return string
	 */
	public static function normalize_path( $path ) {
		if ( empty( $path ) ) {
			return '';
		}

		$parsed = wp_parse_url( $path );
		$clean_path = isset( $parsed['path'] ) ? $parsed['path'] : $path;
		$clean_path = untrailingslashit( $clean_path );
		$clean_path = trim( $clean_path, '/' );

		return strtolower( $clean_path );
	}

	/**
	 * Determine if a target URL points back to our own site and extract its internal slug.
	 *
	 * @param string $target Target URL or path.
	 * @param string $type Target type ('url' or 'post').
	 * @return string|false Internal normalized slug or false if external/unresolvable.
	 */
	public static function get_internal_slug_from_target( $target, $type = 'url' ) {
		if ( 'post' === $type ) {
			$permalink = get_permalink( intval( $target ) );
			if ( $permalink ) {
				$parsed = wp_parse_url( $permalink );
				if ( isset( $parsed['path'] ) ) {
					return self::normalize_path( $parsed['path'] );
				}
			}
			return false;
		}

		if ( empty( $target ) ) {
			return false;
		}

		// If relative path
		if ( strpos( $target, 'http://' ) !== 0 && strpos( $target, 'https://' ) !== 0 ) {
			return self::normalize_path( $target );
		}

		$home_url   = home_url();
		$site_parts = wp_parse_url( $home_url );
		$target_parts = wp_parse_url( $target );

		// Check if host matches
		$site_host   = isset( $site_parts['host'] ) ? strtolower( $site_parts['host'] ) : '';
		$target_host = isset( $target_parts['host'] ) ? strtolower( $target_parts['host'] ) : '';

		if ( ! empty( $site_host ) && ! empty( $target_host ) && $site_host === $target_host ) {
			if ( isset( $target_parts['path'] ) ) {
				return self::normalize_path( $target_parts['path'] );
			}
		}

		return false;
	}

	/**
	 * Audit all rules for redirect chains and circular loops.
	 *
	 * @param array|null $custom_rules Optional rules array (defaults to stored options).
	 * @return array Array containing 'chains', 'loops', 'summary'.
	 */
	public static function audit_all_rules( $custom_rules = null ) {
		$rules = ( null !== $custom_rules ) ? $custom_rules : get_option( self::$option_key, array() );
		if ( ! is_array( $rules ) || empty( $rules ) ) {
			return array(
				'chains'  => array(),
				'loops'   => array(),
				'summary' => array(
					'total_rules'   => 0,
					'chains_count'  => 0,
					'loops_count'   => 0,
					'clean_count'   => 0,
				),
			);
		}

		// Build map of source_slug => rule
		$rule_map = array();
		foreach ( $rules as $rule ) {
			if ( ! empty( $rule['slug'] ) ) {
				$norm = self::normalize_path( $rule['slug'] );
				$rule_map[ $norm ] = $rule;
			}
		}

		$chains = array();
		$loops  = array();

		foreach ( $rule_map as $source_slug => $rule ) {
			$trace = array();
			$visited = array();

			$current_slug = $source_slug;
			$is_loop = false;
			$loop_point = null;

			// Add starting point
			$trace[] = array(
				'slug'   => $rule['slug'],
				'target' => isset( $rule['target'] ) ? $rule['target'] : ( isset( $rule['target_url'] ) ? $rule['target_url'] : '' ),
				'code'   => isset( $rule['code'] ) ? intval( $rule['code'] ) : 301,
				'type'   => isset( $rule['type'] ) ? $rule['type'] : 'url',
				'id'     => isset( $rule['id'] ) ? $rule['id'] : '',
			);
			$visited[ $source_slug ] = true;

			$hops = 0;
			$max_hops = 25; // Safety guard

			while ( $hops < $max_hops ) {
				$last_step = end( $trace );
				$target_internal_slug = self::get_internal_slug_from_target( $last_step['target'], $last_step['type'] );

				if ( false === $target_internal_slug || ! isset( $rule_map[ $target_internal_slug ] ) ) {
					// Reached terminal destination (external URL, page without rule, or final target)
					break;
				}

				// Check for circular loop
				if ( isset( $visited[ $target_internal_slug ] ) ) {
					$is_loop = true;
					$loop_point = $target_internal_slug;
					$next_rule = $rule_map[ $target_internal_slug ];
					$trace[] = array(
						'slug'   => $next_rule['slug'],
						'target' => isset( $next_rule['target'] ) ? $next_rule['target'] : ( isset( $next_rule['target_url'] ) ? $next_rule['target_url'] : '' ),
						'code'   => isset( $next_rule['code'] ) ? intval( $next_rule['code'] ) : 301,
						'type'   => isset( $next_rule['type'] ) ? $next_rule['type'] : 'url',
						'id'     => isset( $next_rule['id'] ) ? $next_rule['id'] : '',
					);
					break;
				}

				// Hop to next rule
				$next_rule = $rule_map[ $target_internal_slug ];
				$visited[ $target_internal_slug ] = true;
				$trace[] = array(
					'slug'   => $next_rule['slug'],
					'target' => isset( $next_rule['target'] ) ? $next_rule['target'] : ( isset( $next_rule['target_url'] ) ? $next_rule['target_url'] : '' ),
					'code'   => isset( $next_rule['code'] ) ? intval( $next_rule['code'] ) : 301,
					'type'   => isset( $next_rule['type'] ) ? $next_rule['type'] : 'url',
					'id'     => isset( $next_rule['id'] ) ? $next_rule['id'] : '',
				);

				$hops++;
			}

			// If it has at least 2 hops (A -> B -> C), or is a loop
			$hop_count = count( $trace ) - 1;

			if ( $is_loop ) {
				$loops[] = array(
					'source'      => $rule['slug'],
					'source_id'   => isset( $rule['id'] ) ? $rule['id'] : '',
					'hops'        => $trace,
					'hop_count'   => $hop_count,
					'loop_slug'   => $loop_point,
					'is_loop'     => true,
				);
			} elseif ( $hop_count >= 1 && count( $trace ) >= 2 ) {
				// We only record chains where target actually redirected to another rule
				$terminal = end( $trace );
				$chains[] = array(
					'source'          => $rule['slug'],
					'source_id'       => isset( $rule['id'] ) ? $rule['id'] : '',
					'hops'            => $trace,
					'hop_count'       => $hop_count,
					'terminal_target' => $terminal['target'],
					'terminal_type'   => $terminal['type'],
					'is_loop'         => false,
				);
			}
		}

		return array(
			'chains'  => $chains,
			'loops'   => $loops,
			'summary' => array(
				'total_rules'  => count( $rules ),
				'chains_count' => count( $chains ),
				'loops_count'  => count( $loops ),
				'clean_count'  => count( $rules ) - count( $chains ) - count( $loops ),
			),
		);
	}

	/**
	 * Flatten a single chain: updates the source rule directly to the final target.
	 *
	 * @param string     $source_identifier Source slug or rule ID of the starting rule.
	 * @param array|null $custom_rules      Optional rules array.
	 * @return bool|array False on failure or array of updated rule details.
	 */
	public static function flatten_chain( $source_identifier, $custom_rules = null ) {
		$audit = self::audit_all_rules( $custom_rules );
		$chain_found = null;

		$norm_source = self::normalize_path( $source_identifier );

		foreach ( $audit['chains'] as $chain ) {
			if ( self::normalize_path( $chain['source'] ) === $norm_source || ( ! empty( $chain['source_id'] ) && $chain['source_id'] === $source_identifier ) ) {
				$chain_found = $chain;
				break;
			}
		}

		if ( ! $chain_found || empty( $chain_found['terminal_target'] ) ) {
			return false;
		}

		$rules = ( null !== $custom_rules ) ? $custom_rules : get_option( self::$option_key, array() );
		$updated = false;
		$new_target = $chain_found['terminal_target'];
		$new_type   = $chain_found['terminal_type'];

		foreach ( $rules as $key => &$rule ) {
			if ( self::normalize_path( $rule['slug'] ) === $norm_source || ( ! empty( $rule['id'] ) && $rule['id'] === $source_identifier ) ) {
				$rule['target']     = $new_target;
				$rule['target_url'] = $new_target;
				$rule['type']       = $new_type;
				$updated            = true;
				break;
			}
		}

		if ( $updated ) {
			if ( null === $custom_rules ) {
				update_option( self::$option_key, $rules );
			}
			return array(
				'success'         => true,
				'source'          => $chain_found['source'],
				'new_target'      => $new_target,
				'terminal_target' => $new_target,
				'terminal_type'   => $new_type,
				'hops'            => $chain_found['hop_count'],
			);
		}

		return false;
	}

	/**
	 * Flatten all detected chains across the entire rulebook in one click.
	 *
	 * @param array|null $custom_rules Optional rules array.
	 * @return array Array with count of flattened rules and list of sources.
	 */
	public static function flatten_all_chains( $custom_rules = null ) {
		$audit = self::audit_all_rules( $custom_rules );
		if ( empty( $audit['chains'] ) ) {
			return array(
				'flattened_count' => 0,
				'flattened_rules' => array(),
			);
		}

		$rules = ( null !== $custom_rules ) ? $custom_rules : get_option( self::$option_key, array() );
		$flattened = array();

		// Index rules by normalized slug
		$rules_by_slug = array();
		foreach ( $rules as $key => $rule ) {
			$norm = self::normalize_path( $rule['slug'] );
			$rules_by_slug[ $norm ] = $key;
		}

		foreach ( $audit['chains'] as $chain ) {
			$norm = self::normalize_path( $chain['source'] );
			if ( isset( $rules_by_slug[ $norm ] ) ) {
				$rule_key = $rules_by_slug[ $norm ];
				$rules[ $rule_key ]['target']     = $chain['terminal_target'];
				$rules[ $rule_key ]['target_url'] = $chain['terminal_target'];
				$rules[ $rule_key ]['type']       = $chain['terminal_type'];
				$flattened[] = array(
					'source'          => $chain['source'],
					'terminal_target' => $chain['terminal_target'],
					'hops'            => $chain['hop_count'],
				);
			}
		}

		if ( ! empty( $flattened ) && null === $custom_rules ) {
			update_option( self::$option_key, $rules );
		}

		return array(
			'flattened_count' => count( $flattened ),
			'flattened_rules' => $flattened,
		);
	}
}
