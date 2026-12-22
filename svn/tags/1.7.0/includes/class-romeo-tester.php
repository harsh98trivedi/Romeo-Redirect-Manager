<?php
/**
 * Romeo Redirect Tester & Debugger
 *
 * Simulates request evaluation, tests physical content conflicts,
 * traces multi-hop rule chains, and provides step-by-step debugging diagnostics.
 *
 * @package Romeo_Redirect_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Romerema_Tester {

	private static $option_key = 'romeo_redirect_manager_rules';

	/**
	 * Test a URL through the redirection engine and produce a full execution trace.
	 *
	 * @param string     $input_url    The URL or path to test.
	 * @param array|null $custom_rules Optional array of rules to test against.
	 * @return array Diagnostic trace and verdict.
	 */
	public static function test_url( $input_url, $custom_rules = null ) {
		$input_url = trim( $input_url );
		if ( empty( $input_url ) ) {
			return array(
				'success' => false,
				'message' => __( 'Please enter a URL or path to test.', 'romeo-redirect-manager' ),
			);
		}

		$parsed = wp_parse_url( $input_url );
		$path   = isset( $parsed['path'] ) ? $parsed['path'] : $input_url;
		$path   = untrailingslashit( $path );
		$path   = trim( $path, '/' );

		$steps = array();

		// Step 1: Normalization
		$steps[] = array(
			'step'    => 1,
			'title'   => __( 'URL Normalization', 'romeo-redirect-manager' ),
			'type'    => 'info',
			'details' => sprintf(
				/* translators: 1: original input, 2: normalized path */
				__( 'Input: "%1$s" &rarr; Normalized Path: "/%2$s"', 'romeo-redirect-manager' ),
				esc_html( $input_url ),
				esc_html( $path )
			),
		);

		// Step 2: Physical Content Check
		$content_found = false;
		$content_details = null;

		$page_by_path = get_page_by_path( $path );
		if ( $page_by_path ) {
			$content_found = true;
			$content_details = array(
				'id'    => $page_by_path->ID,
				'title' => get_the_title( $page_by_path ),
				'type'  => $page_by_path->post_type,
				'link'  => get_permalink( $page_by_path ),
			);
		} else {
			$posts = get_posts( array(
				'name'        => $path,
				'post_type'   => 'any',
				'post_status' => 'publish',
				'numberposts' => 1,
			) );
			if ( ! empty( $posts ) ) {
				$content_found = true;
				$content_details = array(
					'id'    => $posts[0]->ID,
					'title' => get_the_title( $posts[0] ),
					'type'  => $posts[0]->post_type,
					'link'  => get_permalink( $posts[0] ),
				);
			}
		}

		if ( $content_found ) {
			$steps[] = array(
				'step'    => 2,
				'title'   => __( 'Physical Content Check', 'romeo-redirect-manager' ),
				'type'    => 'warning',
				'details' => sprintf(
					/* translators: 1: post type, 2: post title, 3: post ID */
					__( 'Existing %1$s found: "%2$s" (ID: #%3$d). Redirection will be skipped unless Override is enabled on the matching rule.', 'romeo-redirect-manager' ),
					esc_html( $content_details['type'] ),
					esc_html( $content_details['title'] ),
					$content_details['id']
				),
				'content' => $content_details,
			);
		} else {
			$steps[] = array(
				'step'    => 2,
				'title'   => __( 'Physical Content Check', 'romeo-redirect-manager' ),
				'type'    => 'success',
				'details' => __( 'No physical WordPress page or post occupies this path. Safe to redirect.', 'romeo-redirect-manager' ),
			);
		}

		// Step 3: Evaluate Rules
		$rules = ( null !== $custom_rules ) ? $custom_rules : get_option( self::$option_key, array() );
		$matched_rule = null;
		$rule_evaluation_order = 0;
		$rule_bypassed_by_override = false;

		foreach ( $rules as $key => $rule ) {
			$rule_evaluation_order++;
			if ( ! empty( $rule['slug'] ) && strtolower( $rule['slug'] ) === strtolower( $path ) ) {
				$override = isset( $rule['override'] ) && $rule['override'];
				if ( ! $override && $content_found ) {
					$rule_bypassed_by_override = true;
					continue; // Page takes priority
				}
				$matched_rule = $rule;
				$matched_rule['eval_order'] = $rule_evaluation_order;
				break;
			}
		}

		if ( $rule_bypassed_by_override && ! $matched_rule ) {
			$steps[] = array(
				'step'    => 3,
				'title'   => __( 'Rule Evaluation', 'romeo-redirect-manager' ),
				'type'    => 'warning',
				'details' => __( 'A redirect rule matched this slug, but was BYPASSED because existing published content took priority (Override checkbox is unchecked).', 'romeo-redirect-manager' ),
			);
			return array(
				'success'           => true,
				'input_url'         => $input_url,
				'normalized_path'   => '/' . $path,
				'verdict'           => 'content',
				'verdict_label'     => __( 'WordPress Content Loaded', 'romeo-redirect-manager' ),
				'final_status_code' => 200,
				'final_url'         => $content_details['link'],
				'steps'             => $steps,
			);
		}

		if ( ! $matched_rule ) {
			$steps[] = array(
				'step'    => 3,
				'title'   => __( 'Rule Evaluation', 'romeo-redirect-manager' ),
				'type'    => 'neutral',
				'details' => sprintf(
					/* translators: %d: count of rules evaluated */
					__( 'No matching redirect rules found after evaluating %d active rules.', 'romeo-redirect-manager' ),
					count( $rules )
				),
			);

			if ( $content_found ) {
				return array(
					'success'           => true,
					'input_url'         => $input_url,
					'normalized_path'   => '/' . $path,
					'verdict'           => 'content',
					'verdict_label'     => __( 'WordPress Content Loaded', 'romeo-redirect-manager' ),
					'final_status_code' => 200,
					'final_url'         => $content_details['link'],
					'steps'             => $steps,
				);
			}

			// Check 404 Auto-Handler
			$auto_404_enabled = get_option( 'romeo_redirect_404_enabled', '1' );
			if ( $auto_404_enabled ) {
				$fallback_type = get_option( 'romeo_redirect_404_type', 'url' );
				$fallback_url  = '';
				if ( 'home' === $fallback_type ) {
					$fallback_url = home_url( '/' );
				} elseif ( 'post' === $fallback_type ) {
					$post_id = get_option( 'romeo_redirect_404_post_id', 0 );
					$fallback_url = $post_id ? get_permalink( $post_id ) : home_url( '/' );
				} else {
					$fallback_url = get_option( 'romeo_redirect_404_target', '' );
				}

				if ( ! empty( $fallback_url ) ) {
					$steps[] = array(
						'step'    => 4,
						'title'   => __( '404 Auto-Handler Routing', 'romeo-redirect-manager' ),
						'type'    => 'info',
						'details' => sprintf(
							/* translators: %s: fallback destination URL */
							__( '404 Auto-Handler captured this request and redirected it to: %s', 'romeo-redirect-manager' ),
							esc_url( $fallback_url )
						),
					);
					return array(
						'success'           => true,
						'input_url'         => $input_url,
						'normalized_path'   => '/' . $path,
						'verdict'           => '404_handled',
						'verdict_label'     => __( '404 Auto-Redirect Fallback', 'romeo-redirect-manager' ),
						'final_status_code' => 302,
						'final_url'         => $fallback_url,
						'steps'             => $steps,
					);
				}
			}

			$steps[] = array(
				'step'    => 4,
				'title'   => __( '404 Not Found', 'romeo-redirect-manager' ),
				'type'    => 'danger',
				'details' => __( 'No rules or content matched. Request results in standard 404 Not Found page.', 'romeo-redirect-manager' ),
			);

			return array(
				'success'           => true,
				'input_url'         => $input_url,
				'normalized_path'   => '/' . $path,
				'verdict'           => 'standard_404',
				'verdict_label'     => __( '404 Not Found', 'romeo-redirect-manager' ),
				'final_status_code' => 404,
				'final_url'         => '',
				'steps'             => $steps,
			);
		}

		// Step 4: Resolve Target and Trace Chain Hops
		$target_url = '';
		if ( 'post' === $matched_rule['type'] ) {
			$target_url = get_permalink( intval( $matched_rule['target'] ) );
		} else {
			$target_url = isset( $matched_rule['target'] ) ? $matched_rule['target'] : ( isset( $matched_rule['target_url'] ) ? $matched_rule['target_url'] : '' );
		}

		$rule_code = isset( $matched_rule['code'] ) ? intval( $matched_rule['code'] ) : 301;

		$steps[] = array(
			'step'    => 3,
			'title'   => sprintf(
				/* translators: 1: rule evaluation position, 2: HTTP code */
				__( 'Matched Rule (Rule #%1$d, HTTP %2$d)', 'romeo-redirect-manager' ),
				$matched_rule['eval_order'],
				$rule_code
			),
			'type'    => 'success',
			'details' => sprintf(
				/* translators: 1: source slug, 2: target URL, 3: HTTP status code */
				__( 'Rule matched slug "/%1$s" &rarr; Destination: "%2$s" with HTTP %3$d.', 'romeo-redirect-manager' ),
				esc_html( $matched_rule['slug'] ),
				esc_html( $target_url ? $target_url : __( 'None (410 Gone)', 'romeo-redirect-manager' ) ),
				$rule_code
			),
			'rule'    => $matched_rule,
		);

		// Handle 410 Gone immediately
		if ( 410 === $rule_code ) {
			$steps[] = array(
				'step'    => 4,
				'title'   => __( 'Terminal Action: 410 Gone', 'romeo-redirect-manager' ),
				'type'    => 'warning',
				'details' => __( 'HTTP 410 Gone emitted. Search crawlers will permanently de-index this URL. No further hops evaluated.', 'romeo-redirect-manager' ),
			);
			return array(
				'success'           => true,
				'url'               => $input_url,
				'input_url'         => $input_url,
				'normalized_path'   => '/' . $path,
				'verdict'           => '410_gone',
				'verdict_label'     => __( '410 Gone (Resource Deleted)', 'romeo-redirect-manager' ),
				'final_status_code' => 410,
				'final_code'        => 410,
				'final_url'         => '',
				'final_destination' => '',
				'matched_rule'      => $matched_rule,
				'is_chain'          => false,
				'hops'              => array(),
				'steps'             => $steps,
			);
		}

		// Trace further hops for redirect chains/loops
		require_once dirname( __FILE__ ) . '/class-romeo-chain-detector.php';
		$hops_trace = array(
			array(
				'slug'   => $matched_rule['slug'],
				'target' => $target_url,
				'code'   => $rule_code,
			),
		);
		$visited = array( strtolower( $path ) => true );
		$current_target = $target_url;
		$is_loop = false;
		$final_code = $rule_code;

		for ( $i = 0; $i < 15; $i++ ) {
			$next_slug = Romerema_Chain_Detector::get_internal_slug_from_target( $current_target );
			if ( false === $next_slug ) {
				break;
			}

			// Find if next_slug matches another rule
			$found_next = null;
			foreach ( $rules as $r ) {
				if ( ! empty( $r['slug'] ) && strtolower( $r['slug'] ) === $next_slug ) {
					$found_next = $r;
					break;
				}
			}

			if ( ! $found_next ) {
				break;
			}

			if ( isset( $visited[ $next_slug ] ) ) {
				$is_loop = true;
				$hops_trace[] = array(
					'slug'   => $found_next['slug'],
					'target' => $found_next['target'],
					'code'   => isset( $found_next['code'] ) ? intval( $found_next['code'] ) : 301,
					'loop'   => true,
				);
				break;
			}

			$visited[ $next_slug ] = true;
			$raw_next_target = isset( $found_next['target'] ) ? $found_next['target'] : ( isset( $found_next['target_url'] ) ? $found_next['target_url'] : '' );
			$next_target = ( 'post' === $found_next['type'] ) ? get_permalink( intval( $raw_next_target ) ) : $raw_next_target;
			$next_code   = isset( $found_next['code'] ) ? intval( $found_next['code'] ) : 301;

			$hops_trace[] = array(
				'slug'   => $found_next['slug'],
				'target' => $next_target,
				'code'   => $next_code,
			);
			$current_target = $next_target;
			$final_code     = $next_code;
		}

		if ( $is_loop ) {
			$steps[] = array(
				'step'    => 4,
				'title'   => __( 'Redirect Loop Detected!', 'romeo-redirect-manager' ),
				'type'    => 'danger',
				'details' => __( 'This URL creates an infinite circular redirection loop! Visitors and crawlers will experience "Too Many Redirects" errors.', 'romeo-redirect-manager' ),
				'hops'    => $hops_trace,
			);
			return array(
				'success'           => true,
				'input_url'         => $input_url,
				'normalized_path'   => '/' . $path,
				'verdict'           => 'loop',
				'verdict_label'     => __( 'Infinite Redirect Loop (Broken)', 'romeo-redirect-manager' ),
				'final_status_code' => 508,
				'final_url'         => $current_target,
				'hops'              => $hops_trace,
				'steps'             => $steps,
			);
		}

		if ( count( $hops_trace ) > 1 ) {
			$steps[] = array(
				'step'    => 4,
				'title'   => sprintf(
					/* translators: %d: number of redirect hops */
					__( 'Redirect Chain Detected (%d hops)', 'romeo-redirect-manager' ),
					count( $hops_trace )
				),
				'type'    => 'warning',
				'details' => sprintf(
					/* translators: %s: final destination URL */
					__( 'URL passes through multiple intermediate redirects before terminating at: %s. Use "Flatten Chain" to redirect directly in 1 hop.', 'romeo-redirect-manager' ),
					esc_url( $current_target )
				),
				'hops'    => $hops_trace,
			);
		} else {
			$steps[] = array(
				'step'    => 4,
				'title'   => __( 'Clean Direct Redirect', 'romeo-redirect-manager' ),
				'type'    => 'success',
				'details' => sprintf(
					/* translators: 1: HTTP status code, 2: final destination URL */
					__( 'Clean 1-hop redirect with HTTP %1$d to %2$s', 'romeo-redirect-manager' ),
					$final_code,
					esc_url( $current_target )
				),
			);
		}

		return array(
			'success'           => true,
			'url'               => $input_url,
			'input_url'         => $input_url,
			'normalized_path'   => '/' . $path,
			'verdict'           => 'redirect',
			'verdict_label'     => sprintf( __( 'HTTP %d Redirect', 'romeo-redirect-manager' ), $final_code ),
			'final_status_code' => $final_code,
			'final_code'        => $final_code,
			'final_url'         => $current_target,
			'final_destination' => $current_target,
			'matched_rule'      => $matched_rule,
			'is_chain'          => count( $hops_trace ) > 1,
			'hops'              => $hops_trace,
			'steps'             => $steps,
		);
	}

	/**
	 * Alias for test_url()
	 */
	public static function evaluate_url( $input_url, $custom_rules = null ) {
		return self::test_url( $input_url, $custom_rules );
	}
}
