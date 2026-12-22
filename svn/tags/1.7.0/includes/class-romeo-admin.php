<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Romerema_Admin {

    private $option_key = 'romeo_redirect_manager_rules';

    public function __construct() {
        add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
        add_action( 'wp_dashboard_setup', array( $this, 'register_dashboard_widget' ) );
        
        // AJAX
        add_action( 'wp_ajax_romerema_save_redirect', array( $this, 'ajax_save_redirect' ) );
        add_action( 'wp_ajax_romerema_delete_redirect', array( $this, 'ajax_delete_redirect' ) );
        add_action( 'wp_ajax_romerema_bulk_delete', array( $this, 'ajax_bulk_delete' ) );
        add_action( 'wp_ajax_romerema_search_posts', array( $this, 'ajax_search_posts' ) );
        add_action( 'wp_ajax_romerema_export_redirects', array( $this, 'ajax_export_redirects' ) );
        add_action( 'wp_ajax_romerema_export_csv', array( $this, 'ajax_export_csv' ) );
        add_action( 'wp_ajax_romerema_preview_import', array( $this, 'ajax_preview_import' ) );
        add_action( 'wp_ajax_romerema_import_redirects', array( $this, 'ajax_import_redirects' ) );
        add_action( 'wp_ajax_romerema_check_conflict', array( $this, 'ajax_check_conflict' ) );
        add_action( 'wp_ajax_romerema_save_404', array( $this, 'ajax_save_404' ) );
        add_action( 'wp_ajax_romerema_toggle_override', array( $this, 'ajax_toggle_override' ) );
        add_action( 'wp_ajax_romerema_toggle_404',     array( $this, 'ajax_toggle_404_enabled' ) );
        add_action( 'wp_ajax_romerema_audit_chains',   array( $this, 'ajax_audit_chains' ) );
        add_action( 'wp_ajax_romerema_flatten_chain',  array( $this, 'ajax_flatten_chain' ) );
        add_action( 'wp_ajax_romerema_flatten_all_chains', array( $this, 'ajax_flatten_all_chains' ) );
        add_action( 'wp_ajax_romerema_test_redirect',  array( $this, 'ajax_test_redirect' ) );
        add_action( 'wp_ajax_romerema_get_404_logs',   array( $this, 'ajax_get_404_logs' ) );
        add_action( 'wp_ajax_romerema_clear_404_logs', array( $this, 'ajax_clear_404_logs' ) );
        add_action( 'wp_ajax_romerema_delete_404_log', array( $this, 'ajax_delete_404_log' ) );
        add_action( 'wp_ajax_romerema_save_404_settings', array( $this, 'ajax_save_404_settings' ) );
    }

    public function add_admin_menu() {
        $icon_url = plugins_url( 'assets/images/icon.svg', dirname( __FILE__ ) . '/../romeo-redirect-manager.php' );
        add_menu_page(
            __( 'Romeo Redirects', 'romeo-redirect-manager' ),
            __( 'Romeo Redirects', 'romeo-redirect-manager' ),
            'manage_options',
            'romeo-redirect-manager',
            array( $this, 'render_admin_page' ),
            $icon_url,
            80
        );

        add_submenu_page(
            'romeo-redirect-manager',
            __( 'Redirects', 'romeo-redirect-manager' ),
            __( 'Redirects', 'romeo-redirect-manager' ),
            'manage_options',
            'romeo-redirect-manager',
            array( $this, 'render_admin_page' )
        );

        add_submenu_page(
            'romeo-redirect-manager',
            __( 'Chain & Loop Audit', 'romeo-redirect-manager' ),
            __( 'Chain & Loop Audit', 'romeo-redirect-manager' ),
            'manage_options',
            'romeo-redirect-manager-chains',
            array( $this, 'render_chains_page' )
        );

        add_submenu_page(
            'romeo-redirect-manager',
            __( '404 Logs', 'romeo-redirect-manager' ),
            __( '404 Logs', 'romeo-redirect-manager' ),
            'manage_options',
            'romeo-redirect-manager-404-logs',
            array( $this, 'render_404_logs_page' )
        );

        add_submenu_page(
            'romeo-redirect-manager',
            __( 'Sitemap Scanner', 'romeo-redirect-manager' ),
            __( 'Sitemap Scanner', 'romeo-redirect-manager' ),
            'manage_options',
            'romeo-redirect-manager-sitemap',
            array( $this, 'render_sitemap_page' )
        );

        add_submenu_page(
            'romeo-redirect-manager',
            __( '404 Settings', 'romeo-redirect-manager' ),
            __( '404 Settings', 'romeo-redirect-manager' ),
            'manage_options',
            'romeo-redirect-manager-404',
            array( $this, 'render_404_page' )
        );
    }

    public function enqueue_assets( $hook ) {
        $main_file = dirname( __FILE__ ) . '/../romeo-redirect-manager.php';

        $css_ver = file_exists( dirname( $main_file ) . '/assets/css/admin.css' ) ? filemtime( dirname( $main_file ) . '/assets/css/admin.css' ) : ( defined( 'ROMEREMA_VERSION' ) ? ROMEREMA_VERSION : '1.7.0' );
        $js_ver  = file_exists( dirname( $main_file ) . '/assets/js/admin.js' ) ? filemtime( dirname( $main_file ) . '/assets/js/admin.js' ) : ( defined( 'ROMEREMA_VERSION' ) ? ROMEREMA_VERSION : '1.7.0' );

        // Load CSS on ALL admin pages so the sidebar icon is styled everywhere.
        wp_enqueue_style( 'romeo-admin-css', plugins_url( 'assets/css/admin.css', $main_file ), array(), $css_ver );

        // Load JS only on plugin pages (heavy, not needed elsewhere).
        if ( strpos( $hook, 'romeo-redirect-manager' ) === false ) {
            return;
        }

        wp_enqueue_script( 'romeo-admin-js', plugins_url( 'assets/js/admin.js', $main_file ), array(), $js_ver, true );

        $default_sitemap = class_exists( 'Romerema_Sitemap_Scanner' ) ? Romerema_Sitemap_Scanner::get_default_sitemap_url() : home_url( '/wp-sitemap.xml' );

        wp_localize_script( 'romeo-admin-js', 'romerema_vars', array(
            'nonce'                => wp_create_nonce( 'romerema_save_nonce' ),
            'delete_nonce'         => wp_create_nonce( 'romerema_delete_nonce' ),
            'import_nonce'         => wp_create_nonce( 'romerema_import_nonce' ),
            'export_nonce'         => wp_create_nonce( 'romerema_export_nonce' ),
            'check_nonce'          => wp_create_nonce( 'romerema_check_nonce' ),
            'save_404_nonce'       => wp_create_nonce( 'romerema_save_404_nonce' ),
            'toggle_404_nonce'     => wp_create_nonce( 'romerema_toggle_404_nonce' ),
            'sitemap_nonce'        => wp_create_nonce( 'romerema_sitemap_nonce' ),
            'chains_nonce'         => wp_create_nonce( 'romerema_chains_nonce' ),
            'test_nonce'           => wp_create_nonce( 'romerema_test_nonce' ),
            'preview_import_nonce' => wp_create_nonce( 'romerema_preview_import_nonce' ),
            'logs_404_nonce'       => wp_create_nonce( 'romerema_logs_404_nonce' ),
            'default_sitemap'      => $default_sitemap,
            'admin_url'            => admin_url(),
            'site_url'             => home_url(),
        ));
    }

    /**
     * Render unified brand header, navigation tabs, global tools, and primary action across all plugin pages.
     *
     * @param string $active_page Identifier for active page: 'redirects', 'chains', '404-logs', 'sitemap', '404-handler'.
     * @param string $primary_action_html HTML for the right-hand primary action button.
     */
    public function render_header( $active_page = 'redirects', $primary_action_html = '' ) {
        $logo_url = plugins_url( 'assets/images/icon.svg', dirname( __FILE__ ) . '/../romeo-redirect-manager.php' );
        ?>
        <div class="rr-header">
            <div class="rr-brand">
                <div class="rr-logo-icon">
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=romeo-redirect-manager' ) ); ?>" style="display:flex;">
                        <img src="<?php echo esc_url( $logo_url ); ?>" alt="Redirection Romeo" style="width:48px;height:48px;">
                    </a>
                </div>
                <div>
                    <h1 style="margin:0;"><a href="<?php echo esc_url( admin_url( 'admin.php?page=romeo-redirect-manager' ) ); ?>" style="text-decoration:none; color:inherit;">Redirection Romeo</a></h1>
                    <small>by <a href="https://harsh98trivedi.github.io/" target="_blank" style="color:#f0405f; text-decoration:none; font-weight:600;">Harsh Trivedi</a></small>
                </div>
            </div>

            <div class="rr-header-actions" style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
                <?php if ( 'redirects' !== $active_page ) : ?>
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=romeo-redirect-manager' ) ); ?>" class="rr-btn header-action-btn" style="text-decoration:none;">
                    <span class="dashicons dashicons-list-view" style="color:#3b82f6;"></span> <span class="rr-btn-text"><?php esc_html_e( 'All Redirects', 'romeo-redirect-manager' ); ?></span>
                </a>
                <span class="rr-header-divider"></span>
                <?php endif; ?>

                <a href="https://wordpress.org/support/plugin/romeo-redirect-manager/reviews/#new-post" target="_blank" rel="noopener noreferrer" class="rr-btn header-action-btn" style="text-decoration:none;">
                    <span class="dashicons dashicons-star-filled" style="color:#fbbf24; font-size:16px; width:16px; height:16px;"></span> <span class="rr-btn-text"><?php esc_html_e( 'Rate', 'romeo-redirect-manager' ); ?></span>
                </a>
                <a href="https://buymeacoffee.com/harshtrivedi" target="_blank" rel="noopener noreferrer" class="rr-btn header-action-btn" style="text-decoration:none;">
                    <span class="dashicons dashicons-heart" style="color:#ff4d6d; font-size:16px; width:16px; height:16px;"></span> <span class="rr-btn-text"><?php esc_html_e( 'Donate', 'romeo-redirect-manager' ); ?></span>
                </a>
                <button id="rr-btn-import" class="rr-btn header-action-btn" type="button">
                    <span class="dashicons dashicons-upload" style="color:#64748b; font-size:16px; width:16px; height:16px;"></span> <span class="rr-btn-text"><?php esc_html_e( 'Import', 'romeo-redirect-manager' ); ?></span>
                </button>
                <button id="rr-btn-export" class="rr-btn header-action-btn" type="button">
                    <span class="dashicons dashicons-download" style="color:#64748b; font-size:16px; width:16px; height:16px;"></span> <span class="rr-btn-text"><?php esc_html_e( 'Export', 'romeo-redirect-manager' ); ?></span>
                </button>

                <!-- Contextual Primary Action -->
                <?php if ( ! empty( $primary_action_html ) ) : ?>
                    <?php echo $primary_action_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                <?php else : ?>
                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=romeo-redirect-manager&rr_open=new' ) ); ?>" class="rr-btn rr-btn-outline" style="text-decoration:none; display:inline-flex; align-items:center; gap:6px;">
                        <span class="dashicons dashicons-plus-alt2"></span> <span class="rr-btn-text"><?php esc_html_e( 'Create New Redirect', 'romeo-redirect-manager' ); ?></span>
                    </a>
                <?php endif; ?>
            </div>
        </div>
        <?php
    }

    /**
     * Render global modals (Redirect Tester, Import diff preview, Import logs) used across all admin pages.
     */
    public function render_global_modals() {
        ?>
        <input type="file" id="rr-import-file" accept=".json,.csv" style="display:none;" />

        <!-- Live Import Preview Modal (CSV & JSON) -->
        <div id="rr-import-modal" class="rr-modal-overlay hidden" style="position:fixed; top:0; left:0; right:0; bottom:0; background:rgba(0,0,0,0.5); z-index:999999; display:flex; align-items:center; justify-content:center;">
            <div class="rr-creator" style="width:780px; margin:0; max-width:92%; position:relative; max-height:85vh; display:flex; flex-direction:column;">
                <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:12px;">
                    <div>
                        <h3 style="margin:0 0 4px;"><?php esc_html_e( 'Import Redirects & Preview Changes', 'romeo-redirect-manager' ); ?></h3>
                        <p id="rr-import-filename-label" style="color:#64748b; margin:0; font-size:13px;"><?php esc_html_e( 'Review changes below before committing to database.', 'romeo-redirect-manager' ); ?></p>
                    </div>
                    <button id="rr-btn-close-import" style="background:none; border:none; cursor:pointer; padding:4px;">
                        <span class="dashicons dashicons-no-alt" style="color:#94a3b8; font-size:20px;"></span>
                    </button>
                </div>

                <!-- Live Summary Stats Row -->
                <div id="rr-import-stats-row" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(110px, 1fr)); gap:10px; margin-bottom:16px;">
                    <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:10px 12px; text-align:center;">
                        <span style="display:block; font-size:12px; font-weight:600; color:#64748b;"><?php esc_html_e( 'Total In File', 'romeo-redirect-manager' ); ?></span>
                        <span id="rr-import-stat-total" style="font-size:20px; font-weight:700; color:#1e293b;">0</span>
                    </div>
                    <div style="background:#f0fdf4; border:1px solid #bbf7d0; border-radius:8px; padding:10px 12px; text-align:center;">
                        <span style="display:block; font-size:12px; font-weight:600; color:#15803d;"><?php esc_html_e( 'New Rules', 'romeo-redirect-manager' ); ?></span>
                        <span id="rr-import-stat-new" style="font-size:20px; font-weight:700; color:#16a34a;">0</span>
                    </div>
                    <div style="background:#eff6ff; border:1px solid #bfdbfe; border-radius:8px; padding:10px 12px; text-align:center;">
                        <span style="display:block; font-size:12px; font-weight:600; color:#1d4ed8;"><?php esc_html_e( 'Updates', 'romeo-redirect-manager' ); ?></span>
                        <span id="rr-import-stat-updates" style="font-size:20px; font-weight:700; color:#2563eb;">0</span>
                    </div>
                    <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:10px 12px; text-align:center;">
                        <span style="display:block; font-size:12px; font-weight:600; color:#64748b;"><?php esc_html_e( 'Identical', 'romeo-redirect-manager' ); ?></span>
                        <span id="rr-import-stat-identical" style="font-size:20px; font-weight:700; color:#475569;">0</span>
                    </div>
                </div>

                <!-- Live Diff Table -->
                <div style="flex:1; overflow-y:auto; border:1px solid #e2e8f0; border-radius:8px; margin-bottom:16px; background:#ffffff;">
                    <table style="width:100%; border-collapse:collapse; font-size:12.5px;">
                        <thead>
                            <tr style="background:#f8fafc; border-bottom:1px solid #e2e8f0; text-align:left; color:#64748b;">
                                <th style="padding:8px 12px;"><?php esc_html_e( 'Status', 'romeo-redirect-manager' ); ?></th>
                                <th style="padding:8px 12px;"><?php esc_html_e( 'Source Slug', 'romeo-redirect-manager' ); ?></th>
                                <th style="padding:8px 12px;"><?php esc_html_e( 'Destination / Changes', 'romeo-redirect-manager' ); ?></th>
                                <th style="padding:8px 12px;"><?php esc_html_e( 'Code', 'romeo-redirect-manager' ); ?></th>
                            </tr>
                        </thead>
                        <tbody id="rr-import-preview-tbody">
                            <tr>
                                <td colspan="4" style="text-align:center; padding:24px; color:#94a3b8;"><?php esc_html_e( 'Parsing file...', 'romeo-redirect-manager' ); ?></td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Import Strategy Controls -->
                <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:12px 16px; margin-bottom:16px; display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:12px;">
                    <label style="font-weight:600; display:flex; align-items:center; gap:8px; cursor:pointer; font-size:13px; color:#334155;">
                        <input type="checkbox" id="rr-import-update" checked style="accent-color:var(--rr-primary);"> 
                        <?php esc_html_e( 'Update existing redirects with matching slugs', 'romeo-redirect-manager' ); ?>
                    </label>
                    <div style="display:flex; gap:8px;">
                        <button type="button" id="rr-btn-cancel-import" class="rr-btn rr-btn-cancel" style="padding:8px 16px;"><?php esc_html_e( 'Cancel', 'romeo-redirect-manager' ); ?></button>
                        <button type="button" id="rr-btn-merge" class="rr-btn rr-btn-primary" style="padding:8px 18px;"><?php esc_html_e( 'Apply Import (Merge)', 'romeo-redirect-manager' ); ?></button>
                        <button type="button" id="rr-btn-overwrite" class="rr-btn rr-btn-secondary" style="padding:8px 14px; color:#ef4444; border-color:#fca5a5; font-size:12px;"><?php esc_html_e( 'Overwrite All', 'romeo-redirect-manager' ); ?></button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Interactive Redirect Tester Modal -->
        <div id="rr-tester-modal" class="rr-modal-overlay hidden" style="position:fixed; top:0; left:0; right:0; bottom:0; background:rgba(0,0,0,0.5); z-index:999999; display:flex; align-items:center; justify-content:center;">
            <div class="rr-creator" style="width:720px; margin:0; max-width:92%; position:relative; max-height:85vh; display:flex; flex-direction:column;">
                <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:16px;">
                    <div>
                        <h3 style="margin:0 0 4px; display:flex; align-items:center; gap:8px;">
                            <span class="dashicons dashicons-search" style="color:#3b82f6;"></span>
                            <?php esc_html_e( 'Redirect Tester & Debugger', 'romeo-redirect-manager' ); ?>
                        </h3>
                        <p style="color:#64748b; margin:0; font-size:13px;">
                            <?php esc_html_e( 'Simulate URL evaluation order, detect WordPress content conflicts, and inspect full redirect chain hops.', 'romeo-redirect-manager' ); ?>
                        </p>
                    </div>
                    <button type="button" id="rr-btn-close-tester" style="background:none; border:none; cursor:pointer; padding:4px;">
                        <span class="dashicons dashicons-no-alt" style="color:#94a3b8; font-size:20px;"></span>
                    </button>
                </div>

                <form id="rr-tester-form" action="javascript:void(0);" onsubmit="return false;" style="display:flex; gap:8px; margin-bottom:20px;">
                    <input type="text" id="rr-tester-input" class="rr-input" placeholder="e.g. /old-campaign or https://example.com/item?ref=promo" style="flex:1;" required>
                    <button type="submit" id="rr-tester-btn" class="rr-btn rr-btn-primary" style="white-space:nowrap; padding:0 20px;">
                        <span class="dashicons dashicons-controls-play" style="font-size:16px; width:16px; height:16px;"></span> <?php esc_html_e( 'Test URL', 'romeo-redirect-manager' ); ?>
                    </button>
                </form>

                <!-- Tester Trace Output Container -->
                <div id="rr-tester-output" class="hidden" style="flex:1; overflow-y:auto; border-radius:10px; background:#f8fafc; border:1px solid #e2e8f0; padding:16px;">
                    <div id="rr-tester-verdict-card" style="margin-bottom:16px; padding:14px 18px; border-radius:10px; background:white; border:1px solid #e2e8f0; display:flex; align-items:center; justify-content:space-between;">
                        <div>
                            <span style="font-size:12px; font-weight:600; color:#64748b; display:block;"><?php esc_html_e( 'Verdict', 'romeo-redirect-manager' ); ?></span>
                            <strong id="rr-tester-verdict-title" style="font-size:16px; color:#1e293b;">-</strong>
                        </div>
                        <div style="text-align:right;">
                            <span style="font-size:12px; font-weight:600; color:#64748b; display:block;"><?php esc_html_e( 'Status Code', 'romeo-redirect-manager' ); ?></span>
                            <span id="rr-tester-verdict-code" style="display:inline-block; padding:4px 12px; border-radius:999px; font-size:13px; font-weight:700; background:#e2e8f0; color:#1e293b;">-</span>
                        </div>
                    </div>

                    <div id="rr-tester-steps-list" style="display:flex; flex-direction:column; gap:10px;"></div>
                </div>
            </div>
        </div>

        <!-- Import Logs Modal -->
        <div id="rr-import-logs-modal" class="rr-modal-overlay hidden" style="position:fixed; top:0; left:0; right:0; bottom:0; background:rgba(0,0,0,0.5); z-index:999999; display:flex; align-items:center; justify-content:center;">
            <div class="rr-creator" style="width:600px; margin:0; max-width:90%; position:relative; max-height:80vh; display:flex; flex-direction:column;">
                <h3 style="margin-bottom:12px;"><?php esc_html_e( 'Import Status', 'romeo-redirect-manager' ); ?></h3>
                <div id="rr-import-status-text" style="margin-bottom: 16px; font-weight: 600; color: #334155;"></div>
                <div id="rr-import-logs-content" style="flex:1; overflow-y:auto; background: #f8fafc; padding: 12px; border-radius: 8px; border: 1px solid #e2e8f0; font-family: monospace; font-size: 12px; white-space: pre-wrap; margin-bottom: 24px;"></div>
                <button id="rr-btn-close-logs" class="rr-btn rr-btn-primary" style="align-self: flex-end;"><?php esc_html_e( 'Close', 'romeo-redirect-manager' ); ?></button>
                <button id="rr-btn-close-logs-icon" style="position:absolute; top:28px; right:20px; background:none; border:none; cursor:pointer; padding:4px;">
                    <span class="dashicons dashicons-no-alt" style="color:#94a3b8;"></span>
                </button>
            </div>
        </div>
        <?php
    }

    public function render_admin_page() {
        $raw_redirects = get_option( $this->option_key, array() );
        $redirects = array();
        $needs_repair = false;
        
        if ( is_array( $raw_redirects ) ) {
            foreach ( $raw_redirects as $r ) {
                if ( is_array( $r ) && ! empty( $r['slug'] ) ) {
                    if ( ! isset( $r['target'] ) && isset( $r['target_url'] ) ) {
                        $r['target'] = $r['target_url'];
                        $needs_repair = true;
                    }
                    if ( ! isset( $r['date'] ) && isset( $r['created_at'] ) ) {
                        $r['date'] = $r['created_at'];
                        $needs_repair = true;
                    }
                    if ( ! isset( $r['type'] ) ) {
                        $r['type'] = 'url';
                        $needs_repair = true;
                    }
                    $redirects[] = $r;
                }
            }
            if ( $needs_repair || array_values( $raw_redirects ) !== $raw_redirects ) {
                update_option( $this->option_key, $redirects );
            }
        }
        
        $redirects = array_reverse( $redirects ); // Newest first
        ?>
        <div class="rr-wrapper">
            <?php
            $primary_btn = '<button id="rr-btn-new" class="rr-btn rr-btn-outline"><span class="dashicons dashicons-plus-alt2" style="font-size:18px; width:18px; height:18px;"></span> <span class="rr-btn-text">' . esc_html__( 'Create New Redirect', 'romeo-redirect-manager' ) . '</span></button>';
            $this->render_header( 'redirects', $primary_btn );
            ?>

            <?php
            // Chain & Loop Alert Banner
            $chain_audit = class_exists( 'Romerema_Chain_Detector' ) ? Romerema_Chain_Detector::audit_all_rules() : array();
            $detected_chains = isset( $chain_audit['chains'] ) ? count( $chain_audit['chains'] ) : 0;
            $detected_loops  = isset( $chain_audit['loops'] ) ? count( $chain_audit['loops'] ) : 0;
            if ( $detected_chains > 0 || $detected_loops > 0 ) :
            ?>
                <div class="rr-audit-alert-banner" style="background: <?php echo $detected_loops > 0 ? '#fef2f2' : '#fffbeb'; ?>; border: 1px solid <?php echo $detected_loops > 0 ? '#fecaca' : '#fef3c7'; ?>; border-radius: 12px; padding: 14px 20px; margin-bottom: 20px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px;">
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <span class="dashicons <?php echo $detected_loops > 0 ? 'dashicons-warning' : 'dashicons-networking'; ?>" style="font-size: 24px; width: 24px; height: 24px; color: <?php echo $detected_loops > 0 ? '#ef4444' : '#f59e0b'; ?>;"></span>
                        <div>
                            <strong style="color: <?php echo $detected_loops > 0 ? '#991b1b' : '#92400e'; ?>; font-size: 14px;">
                                <?php
                                if ( $detected_loops > 0 ) {
                                    /* translators: 1: loops count, 2: chains count */
                                    printf( esc_html__( 'Audit Warning: %1$d infinite loop(s) and %2$d redirect chain(s) detected!', 'romeo-redirect-manager' ), $detected_loops, $detected_chains );
                                } else {
                                    /* translators: %d: chains count */
                                    printf( esc_html__( 'Redirect Audit: %d multi-hop redirect chain(s) detected in your rules.', 'romeo-redirect-manager' ), $detected_chains );
                                }
                                ?>
                            </strong>
                            <p style="margin: 2px 0 0; font-size: 12.5px; color: <?php echo $detected_loops > 0 ? '#b91c1c' : '#b45309'; ?>;">
                                <?php esc_html_e( 'Redirect chains slow down page load and leak SEO authority. Loops cause ERR_TOO_MANY_REDIRECTS.', 'romeo-redirect-manager' ); ?>
                            </p>
                        </div>
                    </div>
                    <div style="display: flex; gap: 8px;">
                        <a href="<?php echo esc_url( admin_url( 'admin.php?page=romeo-redirect-manager-chains' ) ); ?>" class="rr-btn rr-btn-secondary" style="font-size: 12.5px; padding: 6px 14px; text-decoration: none;">
                            <?php esc_html_e( 'Review & Flatten', 'romeo-redirect-manager' ); ?>
                        </a>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Creator / Edit Panel -->
            <div id="rr-creator-panel" class="rr-creator hidden">
                <h3 id="rr-modal-title"><?php esc_html_e( 'Create Redirect', 'romeo-redirect-manager' ); ?></h3>
                
                <form id="rr-form">
                    <div class="rr-form-row">
                        <!-- Source -->
                        <div class="rr-form-group">
                            <label class="rr-label"><?php esc_html_e( 'Source Slug', 'romeo-redirect-manager' ); ?></label>
                            <div class="rr-input-group">
                                <div class="rr-prefix-box">/</div>
                                <input class="rr-input" type="text" name="slug" placeholder="my-redirection-slug" required>
                            </div>
                        </div>

                        <!-- Type -->
                        <div class="rr-form-group">
                            <label class="rr-label"><?php esc_html_e( 'Target Type', 'romeo-redirect-manager' ); ?></label>
                            <select id="rr-target-type" name="type" class="rr-select">
                                <option value="url"><?php esc_html_e( 'External URL', 'romeo-redirect-manager' ); ?></option>
                                <option value="post"><?php esc_html_e( 'Internal Post / Page', 'romeo-redirect-manager' ); ?></option>
                            </select>
                        </div>
                    </div>

                    <!-- Conflict Warning & Override (Moved Below) -->
                    <div id="rr-conflict-warning" class="rr-warning hidden">
                        <div class="rr-warning-content">
                            <span class="dashicons dashicons-warning"></span> 
                            <span class="rr-warning-text">
                                <?php esc_html_e( 'Warning: A page with this slug already exists.', 'romeo-redirect-manager' ); ?>
                                <a href="#" id="rr-conflict-link" target="_blank"><?php esc_html_e( 'View Page', 'romeo-redirect-manager' ); ?></a>
                            </span>
                        </div>
                        <label class="rr-checkbox-wrapper rr-override-wrapper" style="cursor:pointer; display:inline-flex; align-items:center; gap:8px; margin-top:12px; position:relative; padding:8px 14px; background:#fff7ed; border:1px solid #fed7aa; border-radius:8px; transition:all 0.2s ease;">
                            <input type="checkbox" name="override" id="rr-override-check" value="1" class="rr-custom-checkbox" style="opacity:0; position:absolute; inset:0; width:100%; height:100%; margin:0; z-index:10; cursor:pointer;">
                            <span class="rr-checkbox-box" style="width:18px; height:18px; border-radius:5px; border:2.5px solid #fb923c; display:flex; align-items:center; justify-content:center; background:white; flex-shrink:0; transition:all 0.2s ease;"></span>
                            <span class="rr-override-label" style="font-weight:600; color:#ea580c; font-size:13px; letter-spacing:-0.01em;">Override</span>
                        </label>
                    </div>

                    <div class="rr-form-row">
                        <!-- Target: URL -->
                        <div class="rr-form-group" id="rr-group-url">
                            <label class="rr-label"><?php esc_html_e( 'Target URL', 'romeo-redirect-manager' ); ?> <span id="rr-target-optional-label" class="hidden" style="color:#64748b; font-weight:normal; font-size:12px;">(<?php esc_html_e( 'Optional for 410 Gone', 'romeo-redirect-manager' ); ?>)</span></label>
                            <input class="rr-input" type="text" name="target_url" placeholder="https://www.google.com">
                        </div>

                        <!-- Target: Post -->
                        <div class="rr-form-group hidden" id="rr-group-post" style="position:relative;">
                            <label class="rr-label"><?php esc_html_e( 'Search Content', 'romeo-redirect-manager' ); ?></label>
                            
                            <input class="rr-input" type="text" id="rr-post-search-input" placeholder="<?php esc_attr_e( 'Type to search pages...', 'romeo-redirect-manager' ); ?>">
                            <input type="hidden" name="target_post_id" id="rr-target-post-id">
                            
                            <div id="rr-search-results" class="rr-autocomplete-results hidden"></div>
                            
                            <div id="rr-selected-post" class="rr-post-selected hidden">
                                <span class="dashicons dashicons-admin-links"></span> 
                                <span class="text"></span>
                                <button type="button" class="rr-remove-selection" style="margin-left:auto; cursor:pointer; background:none; border:none;">&times;</button>
                            </div>
                        </div>

                        <!-- HTTP Code -->
                        <div class="rr-form-group">
                            <label class="rr-label"><?php esc_html_e( 'Redirect Type', 'romeo-redirect-manager' ); ?></label>
                            <select name="code" id="rr-code-select" class="rr-select">
                                <option value="301">301 - Permanent Redirect</option>
                                <option value="302">302 - Temporary Redirect</option>
                                <option value="307">307 - Temporary Redirect (No Cache)</option>
                                <option value="308">308 - Permanent Redirect (Preserve Method)</option>
                                <option value="410">410 - Gone (Resource Permanently Removed)</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="rr-form-actions">
                        <button type="button" id="rr-cancel" class="rr-btn rr-btn-cancel"><?php esc_html_e( 'Cancel', 'romeo-redirect-manager' ); ?></button>
                        <button type="submit" id="rr-save-btn" class="rr-btn rr-btn-save"><?php esc_html_e( 'Save Redirect', 'romeo-redirect-manager' ); ?></button>
                    </div>
                </form>
            </div>

            <!-- List View -->
            <div data-view="card">
                
                <div class="rr-search-container">
                    <span class="dashicons dashicons-search rr-search-icon"></span>
                    <input type="text" id="rr-card-search" class="rr-search-input" placeholder="<?php esc_attr_e( 'Type to search redirects...', 'romeo-redirect-manager' ); ?>">
                </div>

                <div class="rr-filters" style="display: flex; gap: 8px; margin-bottom: 12px; flex-wrap: wrap; justify-content: center;">
                    <button class="rr-filter-btn active" data-filter="all">All</button>
                    <button class="rr-filter-btn" data-filter="301">301</button>
                    <button class="rr-filter-btn" data-filter="302">302</button>
                    <button class="rr-filter-btn" data-filter="307">307</button>
                    <button class="rr-filter-btn" data-filter="308">308</button>
                    <button class="rr-filter-btn" data-filter="410">410</button>
                </div>

                <!-- Unified Toolbar Row: Summary Left | Sort & View Controls Right -->
                <div class="rr-toolbar-row">
                    <div id="rr-report-summary"></div>
                    <div class="rr-view-toggles">
                        <div class="rr-sort-wrapper">
                            <select id="rr-sort-select" class="rr-input" style="width: 100%; height: 38px; margin: 0; font-size: 13px;">
                                <option value="date-desc"><?php esc_html_e( 'Newest First', 'romeo-redirect-manager' ); ?></option>
                                <option value="name-asc"><?php esc_html_e( 'Name (A-Z)', 'romeo-redirect-manager' ); ?></option>
                                <option value="hits-desc"><?php esc_html_e( 'Most Hits', 'romeo-redirect-manager' ); ?></option>
                                <option value="type-page"><?php esc_html_e( 'Internal Pages First', 'romeo-redirect-manager' ); ?></option>
                                <option value="type-post"><?php esc_html_e( 'Internal Posts First', 'romeo-redirect-manager' ); ?></option>
                                <option value="type-url"><?php esc_html_e( 'External Sites First', 'romeo-redirect-manager' ); ?></option>
                            </select>
                        </div>
                        <button type="button" id="rr-btn-open-tester" class="rr-btn rr-btn-secondary" title="<?php esc_attr_e( 'Test and debug a redirect URL', 'romeo-redirect-manager' ); ?>" style="height: 38px; padding: 0 12px; font-size: 12.5px; font-weight: 600; border-radius: 10px; display: inline-flex; align-items: center; gap: 5px; background: #ffffff; border: 1px solid #e2e8f0; color: #475569;">
                            <span class="dashicons dashicons-search" style="color: #3b82f6;"></span> <?php esc_html_e( 'Test URL', 'romeo-redirect-manager' ); ?>
                        </button>
                        <button class="rr-view-btn active" data-view="card" title="Card View"><span class="dashicons dashicons-grid-view"></span></button>
                        <button class="rr-view-btn" data-view="list" title="List View"><span class="dashicons dashicons-list-view"></span></button>
                    </div>
                </div>

                <div class="rr-grid card-view" id="rr-card-grid">
                    <?php 
                    // This div is used for both initial empty state and filtering
                    $show_initial_empty = empty( $redirects );
                    ?>
                    <div id="rr-no-results" class="rr-empty-state <?php echo $show_initial_empty ? '' : 'hidden'; ?>">
                        <span class="dashicons dashicons-search"></span>
                        <h3><?php esc_html_e( 'No redirects found', 'romeo-redirect-manager' ); ?></h3>
                        <p><?php esc_html_e( 'Try a different filter or create your first one to get started.', 'romeo-redirect-manager' ); ?></p>
                    </div>

                    <?php if ( ! empty( $redirects ) ) : ?>
                        <?php foreach ( $redirects as $r ) : 
                            if ( ! is_array( $r ) ) continue;
                            
                            $slug_val   = isset( $r['slug'] ) ? $r['slug'] : '';
                            $type_val   = isset( $r['type'] ) ? $r['type'] : 'url';
                            $code_val   = isset( $r['code'] ) ? intval( $r['code'] ) : 301;
                            $id_val     = isset( $r['id'] ) ? $r['id'] : uniqid();
                            $target_val = isset( $r['target'] ) ? $r['target'] : ( isset( $r['target_url'] ) ? $r['target_url'] : '' );
                            $data_attr  = $r;
                            $data_attr['target'] = $target_val;
                            $target_display = $target_val;
                            $target_label   = 'URL Redirect';
                            
                            if ( 'post' === $type_val ) {
                                $target_label = 'Page Redirect';
                                $title = get_the_title( intval( $target_val ) );
                                $ptype_raw = get_post_type( intval( $target_val ) );
                                $detailed_type = $ptype_raw === 'page' ? 'page' : 'post';
                                // If post is deleted, handle gracefully
                                if ( $title ) {
                                    $target_display = $title;
                                    $full_target = get_permalink( intval( $target_val ) );
                                } else {
                                    $target_display = '(Deleted Post ID: ' . intval( $target_val ) . ')';
                                    $full_target = '#';
                                    $detailed_type = 'post'; // fallback
                                }
                                $data_attr['target_title'] = $title;
                            } else {
                                $full_target = $target_val;
                                $detailed_type = 'url';
                            }
                            
                            $full_source = home_url( '/' . $slug_val );
                            $added_ts = isset( $r['date'] ) ? strtotime( $r['date'] ) : ( isset( $r['created_at'] ) ? strtotime( $r['created_at'] ) : 0 );
                        ?>
                            <div class="rr-card" id="card-<?php echo esc_attr( $id_val ); ?>" data-slug="<?php echo esc_attr( strtolower( $slug_val ) ); ?>" data-target="<?php echo esc_attr( strtolower( $target_display ) ); ?>" data-code="<?php echo esc_attr( $code_val ); ?>" data-hits="<?php echo intval( $r['hits'] ?? 0 ); ?>" data-ptype="<?php echo esc_attr( $detailed_type ); ?>" data-added="<?php echo esc_attr( $added_ts ); ?>" style="position:relative;">
                                
                                <?php 
                                    $is_override = isset($r['override']) && ( $r['override'] === true || $r['override'] === '1' || $r['override'] === 'true' );
                                    
                                    // Conflict Check
                                    $conflict_args = array(
                                        'name'        => $r['slug'],
                                        'post_type'   => array( 'post', 'page' ),
                                        'post_status' => 'publish',
                                        'numberposts' => 1
                                    );
                                    $conflicts = get_posts($conflict_args);
                                    $has_conflict = !empty($conflicts);
                                ?>

                                <!-- Slug row: /slug text + inline copy button -->
                                <div class="rr-card-slug-wrap">
                                    <span class="rr-card-slug" id="rr-slug-<?php echo esc_attr( $id_val ); ?>" title="<?php echo esc_attr( $full_source ); ?>" data-copy="<?php echo esc_url( $full_source ); ?>">
                                        <span class="slash">/</span><span class="rr-slug-text"><?php echo esc_html( $slug_val ); ?></span>
                                    </span>
                                    <button class="rr-slug-copy rr-copy-btn" data-copy="<?php echo esc_url( $full_source ); ?>" title="<?php esc_attr_e('Copy source URL', 'romeo-redirect-manager'); ?>">
                                        <span class="dashicons dashicons-admin-page"></span>
                                    </button>
                                </div>

                                <!-- Info: target URL + copy -->
                                <div class="rr-card-info">
                                    <div class="rr-card-info-inner">
                                        <span class="rr-info-label"><?php echo esc_html( $target_label ); ?></span>
                                        <span class="rr-info-value" title="<?php echo esc_attr( $full_target ); ?>" data-copy="<?php echo esc_url( $full_target ); ?>"><?php echo esc_html( $target_display ); ?></span>
                                    </div>
                                    <button class="rr-inline-copy rr-copy-btn" data-copy="<?php echo esc_url( $full_target ); ?>" title="<?php esc_attr_e('Copy target URL', 'romeo-redirect-manager'); ?>">
                                        <span class="dashicons dashicons-admin-page"></span>
                                    </button>
                                </div>

                                <!-- Footer: status + hits -->
                                <div class="rr-card-footer">
                                    <div class="rr-status-block">
                                        <div class="rr-status-dot code-<?php echo esc_attr( $code_val ); ?>"></div>
                                        <span class="rr-status-label"><?php echo esc_attr( $code_val ); ?> <?php echo 410 === $code_val ? 'Gone' : 'Redirect'; ?></span>
                                    </div>
                                    <div class="rr-hits-badge">
                                        <span class="rr-hits-num"><?php echo isset($r['hits']) ? esc_html( $this->format_big_number( $r['hits'] ) ) : '0'; ?></span>
                                        <span class="rr-hits-lbl">HITS</span>
                                    </div>
                                    <?php if( $has_conflict && $is_override ) : ?>
                                    <div class="rr-override-indicator">
                                        <div class="rr-override-dot"></div>
                                        <span>Overridden</span>
                                    </div>
                                    <?php endif; ?>
                                    <?php if( $added_ts > 0 ) : ?>
                                    <div class="rr-date-badge"><?php echo esc_html( date_i18n( get_option('date_format'), $added_ts ) ); ?></div>
                                    <?php endif; ?>
                                </div>

                                <!-- Bottom bar: [☐ checkbox LEFT] ......... [open | edit | delete RIGHT] -->
                                <div class="rr-card-bottom">
                                    <label class="rr-checkbox-wrapper rr-card-select" title="Select">
                                        <input type="checkbox" class="rr-bulk-checkbox" value="<?php echo esc_attr( $id_val ); ?>">
                                        <span class="rr-checkbox-style"></span>
                                    </label>
                                    <div class="rr-card-actions-group">
                                        <a href="<?php echo esc_url( $full_source ); ?>" target="_blank" class="rr-action-btn" title="Open source URL">
                                            <span class="dashicons dashicons-external"></span>
                                        </a>
                                        <button 
                                            class="rr-action-btn rr-edit-btn" 
                                            title="Edit"
                                            data-id="<?php echo esc_attr( $id_val ); ?>"
                                            data-slug="<?php echo esc_attr( $slug_val ); ?>"
                                            data-type="<?php echo esc_attr( $type_val ); ?>"
                                            data-target="<?php echo esc_attr( $target_val ); ?>"
                                            data-code="<?php echo esc_attr( $code_val ); ?>"
                                            data-override="<?php echo isset($r['override']) && $r['override'] ? '1' : '0'; ?>"
                                            <?php if( 'post' === $type_val && isset($data_attr['target_title']) ) : ?>
                                            data-target-title="<?php echo esc_attr( $data_attr['target_title'] ); ?>"
                                            <?php endif; ?>
                                        >
                                            <span class="dashicons dashicons-edit"></span>
                                        </button>
                                        <button onclick="rrDelete('<?php echo esc_attr( $id_val ); ?>')" class="rr-action-btn rr-delete-action-btn" title="Delete">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                            </svg>
                                        </button>
                                    </div>
                                </div>



                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            <?php $this->render_global_modals(); ?>

            <div class="rr-status-info" style="margin-top: 50px; padding: 32px; background: white; border-radius: 16px; font-size: 14px; box-shadow: 0 4px 12px rgba(0,0,0,0.05); border: 1px solid #f1f5f9;">
                <h4 style="margin-top: 0; margin-bottom: 20px; font-weight: 700; color: #0f172a; font-size: 16px;">Understanding Redirect Status Codes</h4>
                <div class="rr-status-list" style="display: flex; flex-direction: column; gap: 12px;">
                    <div class="rr-status-item" data-code="301">
                        <div class="rr-status-item-header">
                            <div class="rr-code-dot code-301"></div>
                            <span class="rr-code-num">301</span>
                            <span class="rr-code-desc">Moved Permanently</span>
                        </div>
                        <div class="rr-status-item-body">
                            The requested resource has been assigned a new permanent URI. Best for SEO as search engines update their index to the new URL.
                        </div>
                    </div>
                    <div class="rr-status-item" data-code="302">
                        <div class="rr-status-item-header">
                            <div class="rr-code-dot code-302"></div>
                            <span class="rr-code-num">302</span>
                            <span class="rr-code-desc">Found (Temporary)</span>
                        </div>
                        <div class="rr-status-item-body">
                            The resource is temporarily located at a different URI. Used when you want search engines to keep the original URL indexed.
                        </div>
                    </div>
                    <div class="rr-status-item" data-code="307">
                        <div class="rr-status-item-header">
                            <div class="rr-code-dot code-307"></div>
                            <span class="rr-code-num">307</span>
                            <span class="rr-code-desc">Temporary Redirect</span>
                        </div>
                        <div class="rr-status-item-body">
                            Similar to 302, but guarantees the HTTP method (e.g., POST) and body remain unchanged during the redirect process.
                        </div>
                    </div>
                    <div class="rr-status-item" data-code="308">
                        <div class="rr-status-item-header">
                            <div class="rr-code-dot code-308"></div>
                            <span class="rr-code-num">308</span>
                            <span class="rr-code-desc">Permanent Redirect</span>
                        </div>
                        <div class="rr-status-item-body">
                            The permanent version of 307. It ensures the HTTP method doesn't change, while signaling a permanent move to search engines.
                        </div>
                    </div>
                    <div class="rr-status-item" data-code="410">
                        <div class="rr-status-item-header">
                            <div class="rr-code-dot code-410"></div>
                            <span class="rr-code-num">410</span>
                            <span class="rr-code-desc">Gone (Resource Removed)</span>
                        </div>
                        <div class="rr-status-item-body">
                            The requested resource has been deliberately and permanently deleted with no forwarding address. Informs search engine crawlers to immediately remove the URL from index and stop asking.
                        </div>
                    </div>
                </div>
            </div>

        </div>
            <!-- Bulk Actions Floating Bar -->
            <div id="rr-bulk-bar" class="rr-bulk-bar hidden">
                <div class="rr-bulk-count"><span id="rr-selected-count">0</span> selected</div>
                <button id="rr-bulk-select-all-btn" class="rr-btn-select-all-bulk" style="margin-right: 12px; background:none; border:none; color:#64748b; cursor:pointer; font-weight:600; font-size:13px; display:flex; align-items:center; gap:4px;">
                    <span class="dashicons dashicons-yes-alt"></span> <span class="rr-btn-text">Select All</span>
                </button>
                <button id="rr-bulk-clear-btn" class="rr-btn-clear-bulk">
                    <span class="dashicons dashicons-no-alt"></span> <span class="rr-btn-text">Clear Selection</span>
                </button>
                <button id="rr-bulk-delete-btn" class="rr-btn rr-btn-delete-bulk" style="background:#FFEBEE; color:var(--rr-primary); border-color:var(--rr-primary); border-width: 1px; border-style: solid; box-shadow:none; gap:6px;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                    </svg> <span class="rr-btn-text">Delete Selection</span>
                </button>
            </div>
        </div>
        <?php
    }

    public function render_404_page() {
        $option_404_enabled = get_option( 'romeo_redirect_404_enabled', '1' );
        $option_404_target  = get_option( 'romeo_redirect_404_target', '' );
        $option_404_type    = get_option( 'romeo_redirect_404_type', 'url' );        $option_404_post_id = get_option( 'romeo_redirect_404_post_id', 0 );
        $logo_url           = plugins_url( 'assets/images/icon.svg', dirname( __FILE__ ) . '/../romeo-redirect-manager.php' );
        
        $post_title = '';
        if ( $option_404_post_id ) {
            $post_title = get_the_title( $option_404_post_id );
            if ( ! $post_title ) {
                $post_title = 'Deleted Post #' . $option_404_post_id;
            }
        }
        ?>
        <div class="rr-wrapper">
            <!-- Header -->
            <?php
            $primary_btn = '<button type="submit" form="rr-404-form" id="rr-btn-header-save-404" class="rr-btn rr-btn-primary" style="height:38px; padding:0 18px; border-radius:12px; display:inline-flex; align-items:center; gap:6px;"><span class="dashicons dashicons-saved" style="font-size:18px; width:18px; height:18px;"></span> <span class="rr-btn-text">' . esc_html__( 'Save 404 Settings', 'romeo-redirect-manager' ) . '</span></button>';
            $this->render_header( '404-handler', $primary_btn );
            ?>

            <!-- Page Title & Subtitle -->
            <div style="margin-bottom: 20px;">
                <h2 style="font-size: 20px; font-weight: 800; color: #1e293b; margin: 0 0 4px;"><?php esc_html_e( '404 Settings & Auto-Handler', 'romeo-redirect-manager' ); ?></h2>
                <p style="margin: 0; color: #64748b; font-size: 13.5px;"><?php esc_html_e( 'Capture broken or missing URLs and redirect visitors to your chosen fallback destination.', 'romeo-redirect-manager' ); ?></p>
            </div>

            <!-- Summary Metric Strip -->
            <div class="rr-stat-strip">
                <div class="rr-stat-strip-item">
                    <span class="rr-stat-strip-label"><?php esc_html_e( 'Auto-Handler Status', 'romeo-redirect-manager' ); ?></span>
                    <div id="rr-stat-404-status" class="rr-stat-strip-value is-text" style="color: <?php echo $option_404_enabled ? '#15803d' : '#b45309'; ?>;">
                        <?php echo $option_404_enabled ? esc_html__( 'Active (redirecting)', 'romeo-redirect-manager' ) : esc_html__( 'Inactive (disabled)', 'romeo-redirect-manager' ); ?>
                    </div>
                </div>
                <div class="rr-stat-strip-item">
                    <span class="rr-stat-strip-label"><?php esc_html_e( 'Fallback Mode', 'romeo-redirect-manager' ); ?></span>
                    <div id="rr-stat-404-type" class="rr-stat-strip-value is-text">
                        <?php
                        if ( 'home' === $option_404_type ) {
                            esc_html_e( 'Homepage', 'romeo-redirect-manager' );
                        } elseif ( 'post' === $option_404_type ) {
                            esc_html_e( 'WordPress Page', 'romeo-redirect-manager' );
                        } else {
                            esc_html_e( 'External URL', 'romeo-redirect-manager' );
                        }
                        ?>
                    </div>
                </div>
                <div class="rr-stat-strip-item">
                    <span class="rr-stat-strip-label"><?php esc_html_e( 'Configured Target', 'romeo-redirect-manager' ); ?></span>
                    <div id="rr-stat-404-dest" class="rr-stat-strip-value is-text" style="color: #2563eb; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                        <?php
                        if ( 'home' === $option_404_type ) {
                            echo esc_html( home_url( '/' ) );
                        } elseif ( 'post' === $option_404_type ) {
                            echo esc_html( $post_title ? $post_title : __( 'Select a page', 'romeo-redirect-manager' ) );
                        } else {
                            echo esc_html( $option_404_target ? $option_404_target : __( 'Not configured', 'romeo-redirect-manager' ) );
                        }
                        ?>
                    </div>
                </div>
            </div>

            <!-- Main Full-Width Configuration Card -->
            <div style="background: white; border-radius: 16px; border: 1px solid #e2e8f0; box-shadow: 0 4px 12px rgba(0,0,0,0.03); padding: 28px 32px; margin-bottom: 30px;">
                
                <!-- ── Enable / Disable Toggle ── -->
                <div class="rr-404-toggle-row" id="rr-404-toggle-row" style="display: flex; justify-content: space-between; align-items: center; padding: 18px 24px; background: #f8fafc; border-radius: 14px; margin-bottom: 28px; border: 1px solid #e2e8f0;">
                    <div>
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <span class="dashicons dashicons-shield" style="color: #f0405f; font-size: 22px; width: 22px; height: 22px;"></span>
                            <h3 style="margin: 0; font-size: 16px; font-weight: 700; color: #1e293b;"><?php esc_html_e( '404 Error Auto-Handler', 'romeo-redirect-manager' ); ?></h3>
                        </div>
                        <p class="rr-404-toggle-desc" id="rr-404-toggle-desc" style="margin: 4px 0 0 30px; font-size: 13px; color: #64748b;">
                            <?php echo $option_404_enabled ? esc_html__( 'Active — 404 Not Found errors are automatically captured and redirected.', 'romeo-redirect-manager' ) : esc_html__( 'Inactive — 404 errors will display the standard theme 404 page.', 'romeo-redirect-manager' ); ?>
                        </p>
                    </div>
                    <label class="rr-toggle-switch" title="<?php esc_attr_e( 'Enable / disable 404 redirect', 'romeo-redirect-manager' ); ?>">
                        <input type="checkbox" id="rr-404-enabled-check" <?php checked( $option_404_enabled, '1' ); ?> data-nonce="<?php echo esc_attr( wp_create_nonce( 'romerema_toggle_404_nonce' ) ); ?>">
                        <span class="rr-toggle-track"><span class="rr-toggle-thumb"></span></span>
                    </label>
                </div>

                <div style="margin-bottom: 20px;">
                    <h3 style="margin: 0 0 4px; font-size: 16px; font-weight: 700; color: #1e293b;"><?php esc_html_e( 'Default 404 Fallback Destination', 'romeo-redirect-manager' ); ?></h3>
                    <p class="rr-404-description" style="margin: 0; font-size: 13.5px; color: #64748b; line-height: 1.5;">
                        <?php esc_html_e( 'Choose where visitors should be redirected when encountering an unhandled 404 page. If disabled or left empty, the standard theme 404 template will load.', 'romeo-redirect-manager' ); ?>
                    </p>
                </div>
                
                <form id="rr-404-form">
                    
                    <!-- Segmented Destination Filter Buttons -->
                    <div class="rr-filters rr-404-filters" style="display: flex; gap: 8px; margin-bottom: 24px; flex-wrap: wrap;">
                        <button type="button" class="rr-filter-btn rr-segment-btn <?php echo ( 'home' === $option_404_type ) ? 'active' : ''; ?>" data-value="home">
                            <span class="dashicons dashicons-admin-home" style="font-size:15px; width:15px; height:15px; vertical-align:text-top;"></span> <?php esc_html_e( 'To Homepage', 'romeo-redirect-manager' ); ?>
                        </button>
                        <button type="button" class="rr-filter-btn rr-segment-btn <?php echo ( 'url' === $option_404_type ) ? 'active' : ''; ?>" data-value="url">
                            <span class="dashicons dashicons-admin-site" style="font-size:15px; width:15px; height:15px; vertical-align:text-top;"></span> <?php esc_html_e( 'External URL', 'romeo-redirect-manager' ); ?>
                        </button>
                        <button type="button" class="rr-filter-btn rr-segment-btn <?php echo ( 'post' === $option_404_type ) ? 'active' : ''; ?>" data-value="post">
                            <span class="dashicons dashicons-admin-page" style="font-size:15px; width:15px; height:15px; vertical-align:text-top;"></span> <?php esc_html_e( 'Existing Page', 'romeo-redirect-manager' ); ?>
                        </button>
                        <input type="hidden" name="type" id="rr-input-type" value="<?php echo esc_attr( $option_404_type ); ?>">
                    </div>

                    <!-- Input Area -->
                    <div class="rr-404-input-wrapper">
                        
                        <!-- Homepage View -->
                        <div id="rr-view-home" class="<?php echo ( 'home' !== $option_404_type ) ? 'hidden' : ''; ?>">
                            <div class="rr-form-group">
                                <label class="rr-label" style="font-weight: 600; font-size: 13.5px; color: #1e293b; margin-bottom: 8px; display: block;"><?php esc_html_e( 'Homepage URL', 'romeo-redirect-manager' ); ?></label>
                                <div class="rr-input-group" style="display: flex; align-items: center; border-radius: 12px; background: #f8fafc; border: 1.5px solid #e2e8f0; height: 48px; max-width: 680px; overflow: hidden;">
                                    <span class="dashicons dashicons-admin-home" style="color: #94a3b8; margin-left: 14px; font-size: 18px; width: 18px; height: 18px;"></span>
                                    <input class="rr-input" type="text" disabled value="<?php echo esc_url( home_url( '/' ) ); ?>" style="border: none !important; box-shadow: none !important; background: transparent !important; height: 100% !important; padding: 0 14px !important; font-size: 14px !important; color: #64748b !important; flex: 1;">
                                </div>
                                <p class="rr-form-help" style="margin-top: 8px; font-size: 13px; color: #94a3b8;"><?php esc_html_e( 'Redirects all 404 traffic to your website homepage.', 'romeo-redirect-manager' ); ?></p>
                            </div>
                        </div>

                        <!-- External URL View -->
                        <div id="rr-view-url" class="<?php echo ( 'url' !== $option_404_type ) ? 'hidden' : ''; ?>">
                            <div class="rr-form-group">
                                <label class="rr-label" style="font-weight: 600; font-size: 13.5px; color: #1e293b; margin-bottom: 8px; display: block;"><?php esc_html_e( 'Destination URL', 'romeo-redirect-manager' ); ?></label>
                                <div class="rr-input-group" style="display: flex; align-items: center; border-radius: 12px; background: #ffffff; border: 1.5px solid #e2e8f0; height: 48px; max-width: 680px; overflow: hidden; transition: all 0.2s ease;">
                                    <span class="dashicons dashicons-admin-links" style="color: #94a3b8; margin-left: 14px; font-size: 18px; width: 18px; height: 18px;"></span>
                                    <input class="rr-input" type="text" name="url_404" placeholder="https://example.com/404-fallback" value="<?php echo esc_attr( $option_404_target ); ?>" style="border: none !important; box-shadow: none !important; background: transparent !important; height: 100% !important; padding: 0 14px !important; font-size: 14px !important; color: #1e293b !important; flex: 1;">
                                </div>
                                <p class="rr-form-help" style="margin-top: 8px; font-size: 13px; color: #94a3b8;"><?php esc_html_e( 'Redirects all 404 traffic to this custom URL.', 'romeo-redirect-manager' ); ?></p>
                            </div>
                        </div>

                        <!-- Post/Page View -->
                        <div id="rr-view-post" class="<?php echo ( 'post' !== $option_404_type ) ? 'hidden' : ''; ?>">
                            <div class="rr-form-group">
                                <label class="rr-label" style="font-weight: 600; font-size: 13.5px; color: #1e293b; margin-bottom: 8px; display: block;"><?php esc_html_e( 'Select Target Page', 'romeo-redirect-manager' ); ?></label>
                                <div style="max-width: 680px;">
                                    <select name="target_post_id" class="rr-select" style="width: 100%; height: 48px; border-radius: 12px; border: 1.5px solid #e2e8f0; font-family: 'Poppins', sans-serif; font-size: 14px; padding: 0 16px; color: #1e293b; background: #ffffff; cursor: pointer;">
                                        <option value="0"><?php esc_html_e( 'Select a published page...', 'romeo-redirect-manager' ); ?></option>
                                        <?php 
                                        $pages = get_pages( array( 'post_status' => 'publish' ) ); 
                                        foreach ( $pages as $page ) {
                                            $selected = ( intval( $option_404_post_id ) === $page->ID ) ? 'selected' : '';
                                            echo '<option value="' . esc_attr( $page->ID ) . '" ' . $selected . '>' . esc_html( $page->post_title ) . '</option>';
                                        }
                                        ?>
                                    </select>
                                </div>
                                <p class="rr-form-help" style="margin-top: 8px; font-size: 13px; color: #94a3b8;"><?php esc_html_e( 'Redirects all 404 traffic to this internal WordPress page.', 'romeo-redirect-manager' ); ?></p>
                            </div>
                        </div>

                    </div>
                    
                    <div style="margin-top: 32px; display: flex; align-items: center; gap: 14px; flex-wrap: wrap;">
                         <button type="submit" id="rr-save-404-btn" class="rr-btn rr-btn-primary" style="height: 44px; padding: 0 24px; border-radius: 12px; font-size: 14px; font-weight: 600; display: inline-flex; align-items: center; gap: 8px;">
                             <span class="dashicons dashicons-saved" style="font-size: 18px; width: 18px; height: 18px;"></span>
                             <span id="rr-save-404-text"><?php esc_html_e( 'Save 404 Settings', 'romeo-redirect-manager' ); ?></span>
                         </button>
                         <span id="rr-save-404-success-msg" class="hidden" style="color: #10b981; font-weight: 600; font-size: 13.5px; display: inline-flex; align-items: center; gap: 6px;">
                             <span class="dashicons dashicons-yes" style="font-size: 18px; width: 18px; height: 18px;"></span> <?php esc_html_e( 'Settings saved successfully!', 'romeo-redirect-manager' ); ?>
                         </span>
                    </div>
                </form>
            </div>
            <?php $this->render_global_modals(); ?>
        </div>
        <?php
    }

    public function render_sitemap_page() {
        $scanner = new Romerema_Sitemap_Scanner();
        $stored = $scanner->get_stored_results();
        $default_sitemap = Romerema_Sitemap_Scanner::get_default_sitemap_url();
        $logo_url = plugins_url( 'assets/images/icon.svg', dirname( __FILE__ ) . '/../romeo-redirect-manager.php' );
        $has_results = ! empty( $stored ) && ! empty( $stored['items'] );
        ?>
        <div class="rr-wrapper">
            <!-- Header -->
            <?php
            $primary_btn = '';
            if ( $has_results ) {
                $primary_btn .= '<button id="rr-sitemap-export-btn" class="rr-btn header-action-btn" style="height:38px;"><span class="dashicons dashicons-download"></span> <span class="rr-btn-text">' . esc_html__( 'Export', 'romeo-redirect-manager' ) . '</span></button> ';
                $primary_btn .= '<button id="rr-sitemap-clear-btn" class="rr-btn header-action-btn" style="height:38px;"><span class="dashicons dashicons-trash"></span> <span class="rr-btn-text">' . esc_html__( 'Clear Results', 'romeo-redirect-manager' ) . '</span></button> ';
            }
            $primary_btn .= '<button id="rr-sitemap-toggle-btn" class="rr-btn rr-btn-outline" style="height:38px; display:inline-flex; align-items:center; gap:6px;"><span class="dashicons dashicons-admin-site-alt3" style="font-size:18px; width:18px; height:18px;"></span> <span class="rr-btn-text">' . esc_html__( 'Scan XML Sitemap', 'romeo-redirect-manager' ) . '</span></button>';

            $this->render_header( 'sitemap', $primary_btn );
            ?>

            <!-- Creator / Scan Configuration Panel -->
            <div id="rr-sitemap-panel" class="rr-creator <?php echo $has_results ? 'hidden' : ''; ?>">
                <h3 id="rr-modal-title"><?php esc_html_e( 'XML Sitemap Scanner & SEO Inspector', 'romeo-redirect-manager' ); ?></h3>
                
                <form id="rr-sitemap-form" onsubmit="return false;">
                    <div class="rr-form-row">
                        <!-- Sitemap URL Input -->
                        <div class="rr-form-group" style="flex: 2; min-width: 0;">
                            <label class="rr-label"><?php esc_html_e( 'XML Sitemap URL', 'romeo-redirect-manager' ); ?></label>
                            <div class="rr-input-group">
                                <div class="rr-prefix-box">
                                    <span class="dashicons dashicons-admin-site-alt3" style="font-size: 20px; width: 20px; height: 20px;"></span>
                                </div>
                                <input class="rr-input" type="url" id="rr-sitemap-url-input" value="<?php echo esc_attr( ! empty( $stored['sitemap_url'] ) ? $stored['sitemap_url'] : $default_sitemap ); ?>" placeholder="<?php echo esc_attr( $default_sitemap ); ?>" required>
                            </div>
                        </div>

                        <!-- Scan Speed & Concurrency Mode -->
                        <div class="rr-form-group" style="flex: 1.2; min-width: 0;">
                            <label class="rr-label"><?php esc_html_e( 'Scan Speed & Mode', 'romeo-redirect-manager' ); ?></label>
                            <select id="rr-sitemap-batch-size" class="rr-select" style="width: 100%; height: 50px; border-radius: 14px; border: 1.5px solid #e2e8f0; font-family: 'Poppins', sans-serif; font-size: 13.5px; padding: 0 14px;">
                                <option value="auto" selected><?php esc_html_e( 'Adaptive Speed (Default)', 'romeo-redirect-manager' ); ?></option>
                                <option value="25"><?php esc_html_e( 'Turbo Fast (25 URLs/req — VPS & Cloud)', 'romeo-redirect-manager' ); ?></option>
                                <option value="10"><?php esc_html_e( 'Balanced (10 URLs/req — Standard)', 'romeo-redirect-manager' ); ?></option>
                                <option value="5"><?php esc_html_e( 'Safe & Gentle (5 URLs/req — Shared Hosting)', 'romeo-redirect-manager' ); ?></option>
                            </select>
                        </div>
                    </div>

                    <!-- Live Scanning Progress Box inside Panel -->
                    <div id="rr-sitemap-progress-box" class="rr-sitemap-progress-box hidden" style="margin-top: 16px;">
                        <div class="rr-sitemap-prog-header">
                            <span id="rr-sitemap-prog-status" class="rr-sitemap-prog-status"><?php esc_html_e( 'Preparing sitemap...', 'romeo-redirect-manager' ); ?></span>
                            <span id="rr-sitemap-prog-percent" class="rr-sitemap-prog-percent">0%</span>
                        </div>
                        <div class="rr-sitemap-bar-track">
                            <div id="rr-sitemap-bar-fill" class="rr-sitemap-bar-fill" style="width: 0%;"></div>
                        </div>
                        <div class="rr-sitemap-prog-footer">
                            <span id="rr-sitemap-prog-counts"><?php esc_html_e( '0 / 0 URLs checked', 'romeo-redirect-manager' ); ?></span>
                            <span id="rr-sitemap-prog-time">0s elapsed</span>
                        </div>
                    </div>

                    <div class="rr-form-actions" style="margin-top: 18px;">
                        <button type="button" id="rr-sitemap-reset-url" class="rr-btn rr-btn-cancel"><?php esc_html_e( 'Auto-Detect URL', 'romeo-redirect-manager' ); ?></button>
                        <button type="button" id="rr-sitemap-stop-btn" class="rr-btn rr-btn-cancel hidden"><?php esc_html_e( 'Stop Scan', 'romeo-redirect-manager' ); ?></button>
                        <button type="button" id="rr-sitemap-scan-btn" class="rr-btn rr-btn-save">
                            <span class="dashicons dashicons-update-alt rr-spin-icon-hidden" id="rr-sitemap-scan-icon"></span>
                            <span id="rr-sitemap-scan-btn-text"><?php esc_html_e( 'Start Sitemap Scan', 'romeo-redirect-manager' ); ?></span>
                        </button>
                    </div>
                </form>
            </div>

            <!-- List / Card View -->
            <div data-view="card">
                <!-- Search Bar (Centered Big Pill) -->
                <div class="rr-search-container">
                    <span class="dashicons dashicons-search rr-search-icon"></span>
                    <input type="text" id="rr-sitemap-search" class="rr-search-input" placeholder="<?php esc_attr_e( 'Type to search sitemap redirects & URLs...', 'romeo-redirect-manager' ); ?>">
                </div>

                <!-- Filter Pills (Centered) -->
                <div class="rr-filters" style="display: flex; gap: 8px; margin-bottom: 12px; flex-wrap: wrap; justify-content: center;">
                    <button class="rr-filter-btn active" data-filter="all">All</button>
                    <button class="rr-filter-btn" data-filter="issues"><?php esc_html_e( 'Issues Only', 'romeo-redirect-manager' ); ?></button>
                    <button class="rr-filter-btn" data-filter="404">404</button>
                    <button class="rr-filter-btn" data-filter="301">301</button>
                    <button class="rr-filter-btn" data-filter="302">302</button>
                    <button class="rr-filter-btn" data-filter="chain"><?php esc_html_e( 'Chains', 'romeo-redirect-manager' ); ?></button>
                    <button class="rr-filter-btn" data-filter="external"><?php esc_html_e( 'External', 'romeo-redirect-manager' ); ?></button>
                    <button class="rr-filter-btn" data-filter="duplicate"><?php esc_html_e( 'Duplicates', 'romeo-redirect-manager' ); ?></button>
                    <button class="rr-filter-btn" data-filter="200">200 OK</button>
                </div>

                <!-- Unified Toolbar Row: Summary Left | Sort & View Controls Right -->
                <div class="rr-toolbar-row">
                    <div id="rr-sitemap-report-summary"></div>
                    <div class="rr-view-toggles">
                        <div class="rr-sort-wrapper">
                            <select id="rr-sitemap-sort-select" class="rr-input" style="width: 100%; height: 38px; margin: 0; font-size: 13px;">
                                <option value="default"><?php esc_html_e( 'Default Order', 'romeo-redirect-manager' ); ?></option>
                                <option value="issues-first"><?php esc_html_e( 'Issues First', 'romeo-redirect-manager' ); ?></option>
                                <option value="code-desc"><?php esc_html_e( 'Status Code (High-Low)', 'romeo-redirect-manager' ); ?></option>
                                <option value="name-asc"><?php esc_html_e( 'Name (A-Z)', 'romeo-redirect-manager' ); ?></option>
                            </select>
                        </div>
                        <button class="rr-view-btn active" data-view="card" title="Card View"><span class="dashicons dashicons-grid-view"></span></button>
                        <button class="rr-view-btn" data-view="list" title="List View"><span class="dashicons dashicons-list-view"></span></button>
                    </div>
                </div>

                <!-- Cards Grid -->
                <div class="rr-grid card-view" id="rr-sitemap-card-grid">
                    <div id="rr-sitemap-no-results" class="rr-empty-state <?php echo $has_results ? 'hidden' : ''; ?>">
                        <span class="dashicons dashicons-search"></span>
                        <h3><?php esc_html_e( 'No sitemap URLs scanned', 'romeo-redirect-manager' ); ?></h3>
                        <p><?php esc_html_e( 'Click "Scan XML Sitemap" above to start analyzing your sitemap.', 'romeo-redirect-manager' ); ?></p>
                    </div>
                </div>
            </div>
            <?php $this->render_global_modals(); ?>
        </div>
        <?php
    }

    public function render_chains_page() {
        require_once dirname( __FILE__ ) . '/class-romeo-chain-detector.php';
        $audit = Romerema_Chain_Detector::audit_all_rules();
        $logo_url = plugins_url( 'assets/images/icon.svg', dirname( __FILE__ ) . '/../romeo-redirect-manager.php' );
        ?>
        <div class="rr-wrapper">
            <!-- Header -->
            <?php
            $primary_btn = '';
            if ( ! empty( $audit['chains'] ) ) {
                $primary_btn = '<button type="button" id="rr-btn-flatten-all" class="rr-btn rr-btn-primary" style="height:38px; padding:0 16px; border-radius:12px; display:inline-flex; align-items:center; gap:6px;"><span class="dashicons dashicons-randomize" style="font-size:18px; width:18px; height:18px;"></span> <span class="rr-btn-text">' . sprintf( esc_html__( 'Flatten All Chains (%d)', 'romeo-redirect-manager' ), count( $audit['chains'] ) ) . '</span></button>';
            } else {
                $primary_btn = '<a href="' . esc_url( admin_url( 'admin.php?page=romeo-redirect-manager&rr_open=new' ) ) . '" class="rr-btn rr-btn-outline" style="text-decoration:none; display:inline-flex; align-items:center; gap:6px;"><span class="dashicons dashicons-plus-alt2"></span> <span class="rr-btn-text">' . esc_html__( 'Create New Redirect', 'romeo-redirect-manager' ) . '</span></a>';
            }
            $this->render_header( 'chains', $primary_btn );
            ?>

            <div style="margin-bottom: 20px;">
                <h2 style="font-size: 20px; font-weight: 800; color: #1e293b; margin: 0 0 4px;"><?php esc_html_e( 'Chain & Loop Audit', 'romeo-redirect-manager' ); ?></h2>
                <p style="margin: 0; color: #64748b; font-size: 13.5px;"><?php esc_html_e( 'Detect and flatten multi-hop redirect chains and resolve dangerous infinite redirect loops.', 'romeo-redirect-manager' ); ?></p>
            </div>

            <!-- Metric Summary Strip -->
            <div class="rr-stat-strip">
                <div class="rr-stat-strip-item">
                    <span class="rr-stat-strip-label"><?php esc_html_e( 'Total Rules', 'romeo-redirect-manager' ); ?></span>
                    <div class="rr-stat-strip-value"><?php echo esc_html( $audit['summary']['total_rules'] ); ?></div>
                </div>
                <div class="rr-stat-strip-item">
                    <span class="rr-stat-strip-label"><?php esc_html_e( 'Chains Detected', 'romeo-redirect-manager' ); ?></span>
                    <div class="rr-stat-strip-value" style="color: <?php echo $audit['summary']['chains_count'] > 0 ? '#c2410c' : '#0f172a'; ?>;"><?php echo esc_html( $audit['summary']['chains_count'] ); ?></div>
                </div>
                <div class="rr-stat-strip-item">
                    <span class="rr-stat-strip-label"><?php esc_html_e( 'Infinite Loops', 'romeo-redirect-manager' ); ?></span>
                    <div class="rr-stat-strip-value" style="color: <?php echo $audit['summary']['loops_count'] > 0 ? '#b91c1c' : '#0f172a'; ?>;"><?php echo esc_html( $audit['summary']['loops_count'] ); ?></div>
                </div>
                <div class="rr-stat-strip-item">
                    <span class="rr-stat-strip-label"><?php esc_html_e( 'Direct 1-Hop Rules', 'romeo-redirect-manager' ); ?></span>
                    <div class="rr-stat-strip-value" style="color: #15803d;"><?php echo esc_html( $audit['summary']['clean_count'] ); ?></div>
                </div>
            </div>

            <!-- Loops Section (If Any) -->
            <?php if ( ! empty( $audit['loops'] ) ) : ?>
            <div style="margin-bottom: 32px; background: white; border-radius: 16px; border: 1px solid #fecaca; box-shadow: 0 4px 12px rgba(239,68,68,0.05); overflow: hidden;">
                <div style="padding: 18px 24px; background: #fef2f2; border-bottom: 1px solid #fecaca; display: flex; align-items: center; gap: 10px;">
                    <span class="dashicons dashicons-warning" style="color: #ef4444; font-size: 22px;"></span>
                    <div>
                        <h3 style="margin: 0; color: #991b1b; font-size: 16px; font-weight: 700;"><?php esc_html_e( 'Critical: Infinite Redirect Loops Detected', 'romeo-redirect-manager' ); ?></h3>
                        <p style="margin: 2px 0 0; color: #b91c1c; font-size: 12.5px;"><?php esc_html_e( 'These rules redirect into each other in a circular loop, crashing browser visits with ERR_TOO_MANY_REDIRECTS.', 'romeo-redirect-manager' ); ?></p>
                    </div>
                </div>
                <div style="padding: 20px 24px;">
                    <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
                        <thead>
                            <tr style="text-align: left; color: #64748b; border-bottom: 1px solid #e2e8f0;">
                                <th style="padding: 10px 14px;"><?php esc_html_e( 'Starting Slug', 'romeo-redirect-manager' ); ?></th>
                                <th style="padding: 10px 14px;"><?php esc_html_e( 'Loop Path', 'romeo-redirect-manager' ); ?></th>
                                <th style="padding: 10px 14px; text-align: right;"><?php esc_html_e( 'Action', 'romeo-redirect-manager' ); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ( $audit['loops'] as $loop ) : ?>
                            <tr style="border-bottom: 1px solid #f1f5f9;">
                                <td style="padding: 12px 14px; font-weight: 600; color: #1e293b;">
                                    /<?php echo esc_html( $loop['source'] ); ?>
                                </td>
                                <td style="padding: 12px 14px;">
                                    <div style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
                                        <?php foreach ( $loop['hops'] as $idx => $hop ) : ?>
                                            <?php if ( $idx > 0 ) : ?><span style="color:#94a3b8;">&rarr;</span><?php endif; ?>
                                            <span style="background: <?php echo ( $hop['slug'] === $loop['loop_slug'] && $idx > 0 ) ? '#fee2e2; color:#b91c1c; font-weight:700;' : '#f1f5f9; color:#334155;'; ?> padding: 3px 8px; border-radius: 6px; font-family: monospace; font-size: 12px;">
                                                /<?php echo esc_html( $hop['slug'] ); ?>
                                            </span>
                                        <?php endforeach; ?>
                                        <span style="color: #ef4444; font-weight: 700; font-size: 11.5px; background: #fee2e2; padding: 2px 6px; border-radius: 4px;"><?php esc_html_e( 'CYCLE', 'romeo-redirect-manager' ); ?></span>
                                    </div>
                                </td>
                                <td style="padding: 12px 14px; text-align: right;">
                                    <a href="<?php echo esc_url( admin_url( 'admin.php?page=romeo-redirect-manager&search=' . urlencode( $loop['source'] ) ) ); ?>" class="rr-btn rr-btn-secondary" style="font-size: 12px; padding: 5px 12px; text-decoration: none;">
                                        <?php esc_html_e( 'Edit Rule', 'romeo-redirect-manager' ); ?>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>

            <!-- Chains Section -->
            <div style="background: white; border-radius: 16px; border: 1px solid #e2e8f0; box-shadow: 0 4px 12px rgba(0,0,0,0.03); overflow: hidden;">
                <div style="padding: 18px 24px; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <h3 style="margin: 0; font-size: 16px; font-weight: 700; color: #1e293b;"><?php esc_html_e( 'Redirect Chains (Multi-Hop Redirects)', 'romeo-redirect-manager' ); ?></h3>
                        <p style="margin: 2px 0 0; font-size: 13px; color: #64748b;"><?php esc_html_e( 'One-click "Flatten Chain" automatically updates the source rule to point directly to the final destination in a single hop.', 'romeo-redirect-manager' ); ?></p>
                    </div>
                </div>

                <div style="padding: 20px 24px;">
                    <?php if ( empty( $audit['chains'] ) ) : ?>
                        <div style="text-align: center; padding: 48px 20px; color: #64748b;">
                            <span class="dashicons dashicons-yes-alt" style="font-size: 48px; width: 48px; height: 48px; color: #10b981; margin-bottom: 12px;"></span>
                            <h4 style="margin: 0 0 6px; font-size: 18px; color: #1e293b; font-weight: 700;"><?php esc_html_e( 'Clean Rulebook! No Redirect Chains Found.', 'romeo-redirect-manager' ); ?></h4>
                            <p style="margin: 0; font-size: 14px;"><?php esc_html_e( 'Every redirect in your system resolves directly to its final destination in 1 hop.', 'romeo-redirect-manager' ); ?></p>
                        </div>
                    <?php else : ?>
                        <table style="width: 100%; border-collapse: collapse; font-size: 13px;" id="rr-chains-table">
                            <thead>
                                <tr style="text-align: left; color: #64748b; border-bottom: 1px solid #e2e8f0;">
                                    <th style="padding: 10px 14px;"><?php esc_html_e( 'Source Slug', 'romeo-redirect-manager' ); ?></th>
                                    <th style="padding: 10px 14px;"><?php esc_html_e( 'Hops', 'romeo-redirect-manager' ); ?></th>
                                    <th style="padding: 10px 14px;"><?php esc_html_e( 'Chain Progression', 'romeo-redirect-manager' ); ?></th>
                                    <th style="padding: 10px 14px;"><?php esc_html_e( 'Final Target', 'romeo-redirect-manager' ); ?></th>
                                    <th style="padding: 10px 14px; text-align: right;"><?php esc_html_e( 'Action', 'romeo-redirect-manager' ); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ( $audit['chains'] as $chain ) : ?>
                                <tr style="border-bottom: 1px solid #f1f5f9;" data-source="<?php echo esc_attr( $chain['source'] ); ?>">
                                    <td style="padding: 14px; font-weight: 600; color: #1e293b;">
                                        /<?php echo esc_html( $chain['source'] ); ?>
                                    </td>
                                    <td style="padding: 14px;">
                                        <span style="background: #fff7ed; color: #c2410c; border: 1px solid #fed7aa; padding: 3px 8px; border-radius: 999px; font-size: 11.5px; font-weight: 700;">
                                            <?php printf( esc_html__( '%d hops', 'romeo-redirect-manager' ), $chain['hop_count'] ); ?>
                                        </span>
                                    </td>
                                    <td style="padding: 14px;">
                                        <div style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
                                            <?php foreach ( $chain['hops'] as $idx => $hop ) : ?>
                                                <?php if ( $idx > 0 ) : ?><span style="color:#94a3b8;">&rarr;</span><?php endif; ?>
                                                <span style="background: #f1f5f9; color: #334155; padding: 3px 8px; border-radius: 6px; font-family: monospace; font-size: 12px;">
                                                    /<?php echo esc_html( $hop['slug'] ); ?>
                                                </span>
                                            <?php endforeach; ?>
                                        </div>
                                    </td>
                                    <td style="padding: 14px; font-family: monospace; font-size: 12.5px; color: #0284c7; max-width: 260px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                        <?php echo esc_html( $chain['terminal_target'] ); ?>
                                    </td>
                                    <td style="padding: 14px; text-align: right;">
                                        <button type="button" class="rr-btn rr-btn-primary rr-btn-flatten-single" data-source="<?php echo esc_attr( $chain['source'] ); ?>" style="font-size: 12px; padding: 6px 14px;">
                                            <span class="dashicons dashicons-randomize" style="font-size: 14px; width: 14px; height: 14px;"></span>
                                            <?php esc_html_e( 'Flatten', 'romeo-redirect-manager' ); ?>
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>
            <?php $this->render_global_modals(); ?>
        </div>
        <?php
    }

    public function render_404_logs_page() {
        require_once dirname( __FILE__ ) . '/class-romeo-404-logger.php';
        $logo_url = plugins_url( 'assets/images/icon.svg', dirname( __FILE__ ) . '/../romeo-redirect-manager.php' );
        $ignore_probes = get_option( 'romeo_404_ignore_probes', '1' );
        $logging_enabled = get_option( 'romeo_404_logging_enabled', '1' );
        $prune_days = get_option( 'romeo_404_prune_days', 30 );
        $custom_patterns = get_option( 'romeo_404_custom_ignore_patterns', '' );

        global $wpdb;
        $table_name = Romerema_404_Logger::get_table_name();
        $total_tracked = 0;
        $total_hits = 0;

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery
        if ( $wpdb->get_var( $wpdb->prepare( "SHOW TABLES LIKE %s", $table_name ) ) === $table_name ) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery
            $total_tracked = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$table_name}" );
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery
            $total_hits = (int) $wpdb->get_var( "SELECT COALESCE(SUM(hit_count), 0) FROM {$table_name}" );
        }
        ?>
        <div class="rr-wrapper">
            <!-- Header -->
            <?php
            $primary_btn = '<button type="button" id="rr-btn-clear-404-logs" class="rr-btn rr-btn-cancel" style="height:38px; padding:0 16px; border-radius:12px; display:inline-flex; align-items:center; gap:6px;"><span class="dashicons dashicons-trash" style="font-size:16px; width:16px; height:16px;"></span> <span class="rr-btn-text">' . esc_html__( 'Clear All Logs', 'romeo-redirect-manager' ) . '</span></button>';
            $this->render_header( '404-logs', $primary_btn );
            ?>

            <div style="margin-bottom: 20px;">
                <h2 style="font-size: 20px; font-weight: 800; color: #1e293b; margin: 0 0 4px;"><?php esc_html_e( '404 Error Intelligence & Logs', 'romeo-redirect-manager' ); ?></h2>
                <p style="margin: 0; color: #64748b; font-size: 13.5px;"><?php esc_html_e( 'Monitor 404 Not Found traffic, identify broken links, and create 1-click redirects.', 'romeo-redirect-manager' ); ?></p>
            </div>

            <!-- Summary Metric Strip -->
            <div class="rr-stat-strip">
                <div class="rr-stat-strip-item">
                    <span class="rr-stat-strip-label"><?php esc_html_e( 'Distinct 404 URLs', 'romeo-redirect-manager' ); ?></span>
                    <div id="rr-stat-total-404-urls" class="rr-stat-strip-value"><?php echo esc_html( $total_tracked ); ?></div>
                </div>
                <div class="rr-stat-strip-item">
                    <span class="rr-stat-strip-label"><?php esc_html_e( 'Aggregated 404 Hits', 'romeo-redirect-manager' ); ?></span>
                    <div class="rr-stat-strip-value" style="color: #dc2626;"><?php echo esc_html( $this->format_big_number( $total_hits ) ); ?></div>
                </div>
                <div class="rr-stat-strip-item">
                    <span class="rr-stat-strip-label"><?php esc_html_e( 'Bot Probe Filter', 'romeo-redirect-manager' ); ?></span>
                    <div class="rr-stat-strip-value is-text" style="color: <?php echo $ignore_probes ? '#15803d' : '#b45309'; ?>;">
                        <?php echo $ignore_probes ? esc_html__( 'Active (probes blocked)', 'romeo-redirect-manager' ) : esc_html__( 'Inactive', 'romeo-redirect-manager' ); ?>
                    </div>
                </div>
                <div class="rr-stat-strip-item">
                    <span class="rr-stat-strip-label"><?php esc_html_e( 'Auto-Pruning', 'romeo-redirect-manager' ); ?></span>
                    <div class="rr-stat-strip-value is-text">
                        <?php printf( esc_html__( 'Every %d days (WP-Cron)', 'romeo-redirect-manager' ), intval( $prune_days ) ); ?>
                    </div>
                </div>
            </div>

            <!-- 404 Log Table Card -->
            <div style="background: white; border-radius: 16px; border: 1px solid #e2e8f0; box-shadow: 0 4px 12px rgba(0,0,0,0.03); overflow: hidden; margin-bottom: 30px;">
                <!-- Filter bar -->
                <div style="padding: 16px 20px; border-bottom: 1px solid #e2e8f0; display: flex; flex-wrap: wrap; gap: 12px; justify-content: space-between; align-items: center; background: #fafbfc;">
                    <div class="rr-input-group" style="flex: 1; min-width: 260px; max-width: 480px; height: 44px; display: flex; align-items: center; border-radius: 12px; background: #ffffff; border: 1.5px solid #e2e8f0; transition: all 0.2s ease;">
                        <span class="dashicons dashicons-search" style="color: #94a3b8; margin-left: 14px; font-size: 18px; width: 18px; height: 18px;"></span>
                        <input type="text" id="rr-404-search-input" class="rr-input" placeholder="<?php esc_attr_e( 'Filter 404 URLs...', 'romeo-redirect-manager' ); ?>" style="border: none !important; box-shadow: none !important; background: transparent !important; height: 100% !important; padding: 0 12px !important; font-size: 13.5px !important; color: #1e293b;">
                    </div>
                    <div class="rr-sort-wrapper" style="min-width: 210px;">
                        <select id="rr-404-sort-select" class="rr-select" style="width: 100%; height: 44px; margin: 0; font-size: 13.5px;">
                            <option value="last_seen|DESC"><?php esc_html_e( 'Most Recently Seen', 'romeo-redirect-manager' ); ?></option>
                            <option value="hit_count|DESC"><?php esc_html_e( 'Most Hits (Top Traffic)', 'romeo-redirect-manager' ); ?></option>
                            <option value="first_seen|ASC"><?php esc_html_e( 'Oldest First', 'romeo-redirect-manager' ); ?></option>
                        </select>
                    </div>
                </div>

                <!-- Table Content -->
                <div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse; font-size: 13px;" id="rr-404-table">
                        <thead>
                            <tr style="text-align: left; color: #64748b; background: #f8fafc; border-bottom: 1px solid #e2e8f0; font-size: 12.5px;">
                                <th style="padding: 12px 20px; font-weight: 600;"><?php esc_html_e( 'Requested 404 URL', 'romeo-redirect-manager' ); ?></th>
                                <th style="padding: 12px 16px; text-align: center; width: 90px; font-weight: 600;"><?php esc_html_e( 'Hits', 'romeo-redirect-manager' ); ?></th>
                                <th style="padding: 12px 16px; width: 170px; font-weight: 600;"><?php esc_html_e( 'Last Seen', 'romeo-redirect-manager' ); ?></th>
                                <th style="padding: 12px 16px; width: 170px; font-weight: 600;"><?php esc_html_e( 'First Seen', 'romeo-redirect-manager' ); ?></th>
                                <th style="padding: 12px 20px; text-align: right; width: 180px; font-weight: 600;"><?php esc_html_e( 'Actions', 'romeo-redirect-manager' ); ?></th>
                            </tr>
                        </thead>
                        <tbody id="rr-404-tbody">
                            <tr>
                                <td colspan="5" style="text-align: center; padding: 40px; color: #94a3b8;">
                                    <span class="dashicons dashicons-update" style="animation: spin 2s linear infinite; font-size: 24px; width: 24px; height: 24px;"></span>
                                    <p style="margin: 8px 0 0;"><?php esc_html_e( 'Loading 404 logs...', 'romeo-redirect-manager' ); ?></p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination / Load More Footer -->
                <div style="padding: 14px 20px; border-top: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; font-size: 13px; color: #64748b; background: #ffffff;">
                    <div id="rr-404-page-info" style="font-weight: 500; font-size: 13px; color: #64748b;"><?php esc_html_e( 'Showing logs...', 'romeo-redirect-manager' ); ?></div>
                    <div id="rr-404-pagination-controls" style="display: flex; align-items: center; gap: 8px;">
                        <button type="button" id="rr-404-load-more-btn" class="rr-btn rr-btn-outline" style="height: 32px; padding: 0 16px; font-size: 12px; font-weight: 600; border-radius: 8px; display: none; align-items: center; gap: 6px; cursor: pointer;">
                            <span class="dashicons dashicons-update" style="font-size: 14px; width: 14px; height: 14px;"></span>
                            <span class="rr-load-more-text"><?php esc_html_e( 'Load More', 'romeo-redirect-manager' ); ?></span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Settings Card: Bot Probe Protection & Auto-Pruning -->
            <div style="background: white; border-radius: 16px; border: 1px solid #e2e8f0; box-shadow: 0 4px 12px rgba(0,0,0,0.03); padding: 24px 28px;">
                <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 16px;">
                    <span class="dashicons dashicons-shield" style="font-size: 24px; width: 24px; height: 24px; color: #3b82f6;"></span>
                    <div>
                        <h3 style="margin: 0; font-size: 16px; font-weight: 700; color: #1e293b;"><?php esc_html_e( 'Bot Probe Protection & Database Safeguards', 'romeo-redirect-manager' ); ?></h3>
                        <p style="margin: 2px 0 0; font-size: 13px; color: #64748b;"><?php esc_html_e( 'Safeguard your WordPress database from millions of scanner probe hits (.env, wp-config, random .php files).', 'romeo-redirect-manager' ); ?></p>
                    </div>
                </div>

                <form id="rr-404-settings-form">
                    <div style="display: flex; flex-direction: column; gap: 16px;">
                        <!-- Master Toggle 1: 404 URL Logging -->
                        <div class="rr-404-setting-toggle-row">
                            <div class="rr-setting-info" style="flex: 1; padding-right: 18px;">
                                <strong class="rr-setting-title"><?php esc_html_e( 'Enable 404 URL Logging', 'romeo-redirect-manager' ); ?></strong>
                                <p class="rr-setting-desc"><?php esc_html_e( 'Tracks broken URLs and aggregates hit counters with zero database row explosion.', 'romeo-redirect-manager' ); ?></p>
                            </div>
                            <label class="rr-toggle-switch" title="<?php esc_attr_e( 'Enable 404 URL Logging', 'romeo-redirect-manager' ); ?>">
                                <input type="checkbox" id="rr-setting-logging-enabled" <?php checked( $logging_enabled, '1' ); ?>>
                                <span class="rr-toggle-track"><span class="rr-toggle-thumb"></span></span>
                            </label>
                        </div>

                        <!-- Master Toggle 2: Ignore Bot Probes -->
                        <div class="rr-404-setting-toggle-row">
                            <div class="rr-setting-info" style="flex: 1; padding-right: 18px;">
                                <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                                    <strong class="rr-setting-title"><?php esc_html_e( 'Ignore Known Vulnerability Scanners & Probes', 'romeo-redirect-manager' ); ?></strong>
                                    <span class="rr-badge-recommended"><?php esc_html_e( 'Recommended', 'romeo-redirect-manager' ); ?></span>
                                </div>
                                <p class="rr-setting-desc"><?php esc_html_e( 'Automatically discards attacks probing for .env, wp-config, phpmyadmin, webdav, xmlrpc, and malicious PHP scripts before touching the database.', 'romeo-redirect-manager' ); ?></p>
                            </div>
                            <label class="rr-toggle-switch" title="<?php esc_attr_e( 'Ignore bot probes', 'romeo-redirect-manager' ); ?>">
                                <input type="checkbox" id="rr-setting-ignore-probes" <?php checked( $ignore_probes, '1' ); ?>>
                                <span class="rr-toggle-track"><span class="rr-toggle-thumb"></span></span>
                            </label>
                        </div>

                        <!-- Auto-Prune Days Input Group -->
                        <div style="padding-top: 4px;">
                            <label class="rr-label" for="rr-setting-prune-days" style="margin-bottom: 8px;">
                                <?php esc_html_e( 'Auto-Prune Logs Older Than (Days)', 'romeo-redirect-manager' ); ?>
                            </label>
                            <div class="rr-number-group">
                                <input type="number" id="rr-setting-prune-days" value="<?php echo esc_attr( $prune_days ); ?>" min="1" max="365" class="rr-input" required>
                                <span class="rr-suffix-box"><?php esc_html_e( 'Days', 'romeo-redirect-manager' ); ?></span>
                            </div>
                            <p class="rr-field-hint">
                                <span class="dashicons dashicons-clock"></span>
                                <?php esc_html_e( 'Runs automatically once per day via WP-Cron.', 'romeo-redirect-manager' ); ?>
                            </p>
                        </div>

                        <!-- Custom Ignored Patterns Textarea -->
                        <div style="padding-top: 4px;">
                            <label class="rr-label" for="rr-setting-custom-patterns" style="margin-bottom: 8px;">
                                <?php esc_html_e( 'Custom Ignored Patterns (One per line)', 'romeo-redirect-manager' ); ?>
                            </label>
                            <textarea id="rr-setting-custom-patterns" class="rr-input rr-textarea" rows="4" placeholder="<?php esc_attr_e( "e.g. .asp\ncgi-bin\n/autodiscover", 'romeo-redirect-manager' ); ?>"><?php echo esc_textarea( $custom_patterns ); ?></textarea>
                            <p class="rr-field-hint">
                                <span class="dashicons dashicons-info-outline"></span>
                                <?php esc_html_e( 'Any 404 URL containing any of these substrings will be silently ignored from the log.', 'romeo-redirect-manager' ); ?>
                            </p>
                        </div>

                        <!-- Action Submit Button -->
                        <div style="margin-top: 12px; display: flex; align-items: center; gap: 14px; flex-wrap: wrap;">
                            <button type="submit" id="rr-save-404-settings-btn" class="rr-btn rr-btn-primary" style="height: 48px; padding: 0 24px; border-radius: 12px; font-size: 14px; font-weight: 600; display: inline-flex; align-items: center; gap: 8px;">
                                <span class="dashicons dashicons-saved" style="font-size: 18px; width: 18px; height: 18px;"></span>
                                <?php esc_html_e( 'Save Protection Settings', 'romeo-redirect-manager' ); ?>
                            </button>
                            <span id="rr-404-settings-msg" style="font-size: 13.5px; font-weight: 600; color: #10b981; display: inline-flex; align-items: center; gap: 6px;" class="hidden">
                                <span class="dashicons dashicons-yes-alt" style="font-size: 18px; width: 18px; height: 18px;"></span>
                                <?php esc_html_e( 'Settings saved successfully!', 'romeo-redirect-manager' ); ?>
                            </span>
                        </div>
                    </div>
                </form>
            </div>
            <?php $this->render_global_modals(); ?>
        </div>
        <?php
    }

    public function ajax_save_redirect() {
        check_ajax_referer( 'romerema_save_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( 'Permission denied.' );
        }

        $id   = isset( $_POST['id'] ) ? sanitize_text_field( wp_unslash( $_POST['id'] ) ) : '';
        $slug = isset( $_POST['slug'] ) ? sanitize_title( wp_unslash( $_POST['slug'] ) ) : '';
        $type = isset( $_POST['type'] ) ? sanitize_text_field( wp_unslash( $_POST['type'] ) ) : 'url';
        $code = isset( $_POST['code'] ) ? intval( wp_unslash( $_POST['code'] ) ) : 301;
        $override = isset( $_POST['override'] ) && $_POST['override'] === 'true';
        
        if ( empty( $slug ) ) {
            wp_send_json_error( 'Slug is required.' );
        }

        $target = '';
        if ( 'post' === $type ) {
            $target = isset( $_POST['target_post_id'] ) ? intval( wp_unslash( $_POST['target_post_id'] ) ) : 0;
            if ( ! $target ) {
                wp_send_json_error( 'Please select a post.' );
            }
        } else {
            $target = isset( $_POST['target_url'] ) ? esc_url_raw( wp_unslash( $_POST['target_url'] ) ) : '';
            if ( 410 !== $code && empty( $target ) ) {
                wp_send_json_error( 'Target URL is required.' );
            }
        }

        $redirects = get_option( $this->option_key, array() );
        
        // Check for duplicates (slug collision), excluding self
        foreach($redirects as $r) {
            if($r['slug'] === $slug && $r['id'] !== $id) {
                wp_send_json_error('Slug is already in use.');
            }
        }

        if ( $id ) {
            // Update
            $updated = false;
            foreach ( $redirects as &$r ) {
                if ( $r['id'] === $id ) {
                    $r['slug']   = $slug;
                    $r['type']   = $type;
                    $r['target'] = $target;
                    $r['code']   = $code;
                    $r['override'] = $override;
                    $updated = true;
                    break;
                }
            }
            if ( ! $updated ) {
                // ID provided but not found? Treat as new or error? 
                // Let's safe fallback to new
            $id = uniqid(); 
                $redirects[] = array(
                    'id'     => $id,
                    'slug'   => $slug,
                    'type'   => $type,
                    'target' => $target,
                    'code'   => $code,
                    'override' => $override,
                    'hits'   => 0,
                    'date'   => current_time('mysql')
                );
            }
        } else {
            // Create New
            $id = uniqid();
            $redirects[] = array(
                'id'     => $id,
                'slug'   => $slug,
                'type'   => $type,
                'target' => $target,
                'code'   => $code,
                'override' => $override,
                'hits'   => 0,
                'date'   => current_time('mysql')
            );
        }

        update_option( $this->option_key, $redirects );

        // Return saved data so JS can inject the card without reloading
        $saved = null;
        foreach ( $redirects as $r ) {
            if ( $r['id'] === $id ) { $saved = $r; break; }
        }
        
        $saved['ptype'] = 'url';
        if ( 'post' === $saved['type'] ) {
            $pt = get_post_type( $saved['target'] );
            $saved['ptype'] = ( $pt === 'page' ) ? 'page' : 'post';
        }

        wp_send_json_success( array(
            'redirect' => $saved,
            'is_edit'  => ! empty( $_POST['id'] ),
            'site_url' => trailingslashit( home_url() ),
            'date_fmt' => date_i18n( get_option( 'date_format' ), strtotime( $saved['date'] ?? 'now' ) ),
        ) );
    }


    public function ajax_delete_redirect() {
        check_ajax_referer( 'romerema_delete_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error();

        $id = isset( $_POST['id'] ) ? sanitize_text_field( wp_unslash( $_POST['id'] ) ) : '';
        $redirects = get_option( $this->option_key, array() );

        foreach ( $redirects as $key => $r ) {
            if ( $r['id'] === $id ) {
                unset( $redirects[ $key ] );
                update_option( $this->option_key, array_values( $redirects ) );
                wp_send_json_success();
            }
        }
        wp_send_json_error( 'Not found' );
    }

    public function ajax_bulk_delete() {
        check_ajax_referer( 'romerema_delete_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error();

        $ids = isset( $_POST['ids'] ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['ids'] ) ) : array();
        
        if ( empty( $ids ) ) {
            wp_send_json_error( 'No items selected' );
        }

        $redirects = get_option( $this->option_key, array() );
        $original_count = count( $redirects );
        
        // Filter out deleted IDs
        $redirects = array_filter( $redirects, function( $r ) use ( $ids ) {
            return ! in_array( $r['id'], $ids, true );
        } );
        
        if ( count( $redirects ) < $original_count ) {
            update_option( $this->option_key, array_values( $redirects ) );
            wp_send_json_success();
        }
        
        wp_send_json_error( 'Nothing deleted' );
    }

    public function ajax_search_posts() {
        // ... (existing search posts logic) ...
        // Verify Nonce
        if ( ! isset( $_GET['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['nonce'] ) ), 'romerema_save_nonce' ) ) {
            wp_send_json_error( 'Invalid nonce' );
        }

        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error();

        $term = isset( $_GET['term'] ) ? sanitize_text_field( wp_unslash( $_GET['term'] ) ) : '';
        
        $query = new WP_Query( array(
            's' => $term,
            'post_type' => array( 'post', 'page' ),
            'posts_per_page' => 10,
            'post_status' => 'publish'
        ) );

        $results = array();
        if ( $query->have_posts() ) {
            while ( $query->have_posts() ) {
                $query->the_post();
                $results[] = array(
                    'id' => get_the_ID(),
                    'title' => get_the_title(),
                    'type' => get_post_type()
                );
            }
        }
        wp_reset_postdata();
        wp_send_json_success( $results );
    }

    public function ajax_export_redirects() {
        check_ajax_referer( 'romerema_export_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( 'Permission denied' );

        $redirects = get_option( $this->option_key, array() );
        
        // Remove hits and ID from export
        foreach ( $redirects as &$redirect ) {
            if ( isset( $redirect['hits'] ) ) unset( $redirect['hits'] );
            if ( isset( $redirect['id'] ) ) unset( $redirect['id'] );
        }
        
        wp_send_json_success( $redirects );
    }

    public function ajax_export_csv() {
        check_ajax_referer( 'romerema_export_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'Permission denied.', 'romeo-redirect-manager' ) );
        }

        $redirects = get_option( $this->option_key, array() );

        header( 'Content-Type: text/csv; charset=utf-8' );
        header( 'Content-Disposition: attachment; filename=romeo-redirects-' . gmdate( 'Y-m-d' ) . '.csv' );
        header( 'Pragma: no-cache' );
        header( 'Expires: 0' );

        $output = fopen( 'php://output', 'w' );
        fputcsv( $output, array( 'slug', 'target', 'code', 'type', 'override', 'hits', 'date' ) );

        foreach ( $redirects as $r ) {
            $target = isset( $r['target'] ) ? $r['target'] : ( isset( $r['target_url'] ) ? $r['target_url'] : '' );
            fputcsv( $output, array(
                isset( $r['slug'] ) ? $r['slug'] : '',
                $target,
                isset( $r['code'] ) ? intval( $r['code'] ) : 301,
                isset( $r['type'] ) ? $r['type'] : 'url',
                ! empty( $r['override'] ) ? 1 : 0,
                isset( $r['hits'] ) ? intval( $r['hits'] ) : 0,
                isset( $r['date'] ) ? $r['date'] : '',
            ) );
        }

        fclose( $output );
        exit;
    }

    public function ajax_preview_import() {
        check_ajax_referer( 'romerema_preview_import_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( 'Permission denied' );

        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        $raw_data  = isset( $_POST['data'] ) ? wp_unslash( $_POST['data'] ) : '';
        $file_name = isset( $_POST['filename'] ) ? sanitize_text_field( wp_unslash( $_POST['filename'] ) ) : '';

        if ( empty( $raw_data ) ) {
            wp_send_json_error( 'No file content received.' );
        }

        $ext     = strtolower( pathinfo( $file_name, PATHINFO_EXTENSION ) );
        $is_json = ( 'json' === $ext || '{' === substr( trim( $raw_data ), 0, 1 ) || '[' === substr( trim( $raw_data ), 0, 1 ) );
        $items   = array();

        if ( $is_json ) {
            $decoded = json_decode( $raw_data, true );
            if ( ! is_array( $decoded ) ) {
                wp_send_json_error( 'Invalid JSON format.' );
            }
            foreach ( $decoded as $row ) {
                if ( isset( $row['slug'] ) ) {
                    $code   = isset( $row['code'] ) ? intval( $row['code'] ) : 301;
                    $target = isset( $row['target'] ) ? $row['target'] : ( isset( $row['target_url'] ) ? $row['target_url'] : '' );
                    $items[] = array(
                        'slug'     => sanitize_title( $row['slug'] ),
                        'target'   => 410 === $code ? '' : esc_url_raw( $target ),
                        'code'     => $code ? $code : 301,
                        'type'     => isset( $row['type'] ) ? sanitize_text_field( $row['type'] ) : 'url',
                        'override' => ! empty( $row['override'] ) ? 1 : 0,
                    );
                }
            }
        } else {
            // Parse CSV lines
            $lines = explode( "\n", str_replace( "\r", '', $raw_data ) );
            if ( empty( $lines ) ) {
                wp_send_json_error( 'Empty CSV file.' );
            }

            $header_line = array_shift( $lines );
            $header = str_getcsv( $header_line );
            $header_map = array();

            foreach ( $header as $idx => $col ) {
                $c = strtolower( trim( $col ) );
                if ( in_array( $c, array( 'slug', 'source', 'old_url', 'from', 'url' ), true ) ) {
                    $header_map['slug'] = $idx;
                } elseif ( in_array( $c, array( 'target', 'destination', 'new_url', 'to', 'redirect' ), true ) ) {
                    $header_map['target'] = $idx;
                } elseif ( in_array( $c, array( 'code', 'status', 'http_code' ), true ) ) {
                    $header_map['code'] = $idx;
                } elseif ( in_array( $c, array( 'type' ), true ) ) {
                    $header_map['type'] = $idx;
                } elseif ( in_array( $c, array( 'override' ), true ) ) {
                    $header_map['override'] = $idx;
                }
            }

            if ( ! isset( $header_map['slug'] ) ) {
                wp_send_json_error( 'CSV must have a "slug", "source", or "old_url" column header.' );
            }

            foreach ( $lines as $line ) {
                $line = trim( $line );
                if ( empty( $line ) ) continue;
                $row = str_getcsv( $line );
                $raw_slug = isset( $header_map['slug'], $row[ $header_map['slug'] ] ) ? trim( $row[ $header_map['slug'] ] ) : '';
                if ( empty( $raw_slug ) ) continue;

                $slug     = sanitize_title( untrailingslashit( trim( $raw_slug, '/' ) ) );
                $code     = isset( $header_map['code'], $row[ $header_map['code'] ] ) ? intval( $row[ $header_map['code'] ] ) : 301;
                $target   = isset( $header_map['target'], $row[ $header_map['target'] ] ) ? trim( $row[ $header_map['target'] ] ) : '';
                $type     = isset( $header_map['type'], $row[ $header_map['type'] ] ) ? trim( $row[ $header_map['type'] ] ) : 'url';
                $override = isset( $header_map['override'], $row[ $header_map['override'] ] ) ? intval( $row[ $header_map['override'] ] ) : 0;

                $items[] = array(
                    'slug'     => $slug,
                    'target'   => 410 === $code ? '' : esc_url_raw( $target ),
                    'code'     => $code ? $code : 301,
                    'type'     => $type ? $type : 'url',
                    'override' => $override ? 1 : 0,
                );
            }
        }

        if ( empty( $items ) ) {
            wp_send_json_error( 'No valid redirect rules found in file.' );
        }

        $current_rules = get_option( $this->option_key, array() );
        $rules_map     = array();
        foreach ( $current_rules as $r ) {
            if ( ! empty( $r['slug'] ) ) {
                $rules_map[ strtolower( $r['slug'] ) ] = $r;
            }
        }

        $summary = array(
            'total'     => count( $items ),
            'new'       => 0,
            'update'    => 0,
            'identical' => 0,
            'invalid'   => 0,
        );

        $diff_items = array();

        foreach ( $items as $item ) {
            if ( empty( $item['slug'] ) ) {
                $summary['invalid']++;
                $item['status'] = 'invalid';
                $diff_items[]   = $item;
                continue;
            }

            $norm = strtolower( $item['slug'] );
            if ( isset( $rules_map[ $norm ] ) ) {
                $existing   = $rules_map[ $norm ];
                $old_target = isset( $existing['target'] ) ? $existing['target'] : ( isset( $existing['target_url'] ) ? $existing['target_url'] : '' );
                $old_code   = isset( $existing['code'] ) ? intval( $existing['code'] ) : 301;

                if ( $old_target === $item['target'] && $old_code === $item['code'] ) {
                    $summary['identical']++;
                    $item['status']     = 'identical';
                    $item['old_target'] = $old_target;
                    $item['old_code']   = $old_code;
                } else {
                    $summary['update']++;
                    $item['status']     = 'update';
                    $item['old_target'] = $old_target;
                    $item['old_code']   = $old_code;
                }
            } else {
                $summary['new']++;
                $item['status'] = 'new';
            }

            $diff_items[] = $item;
        }

        wp_send_json_success( array(
            'summary' => $summary,
            'items'   => $diff_items,
            'raw'     => $items,
        ) );
    }

    public function ajax_import_redirects() {
        check_ajax_referer( 'romerema_import_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( 'Permission denied' );

        $mode            = isset( $_POST['mode'] ) ? sanitize_text_field( wp_unslash( $_POST['mode'] ) ) : 'merge';
        $update_existing = isset( $_POST['update_existing'] ) && ( $_POST['update_existing'] === 'true' || $_POST['update_existing'] === '1' );

        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        $raw_input = isset( $_POST['data'] ) ? wp_unslash( $_POST['data'] ) : '';
        $imported_items = json_decode( $raw_input, true );

        if ( ! is_array( $imported_items ) ) {
            wp_send_json_error( 'Invalid import payload.' );
        }

        $valid_items = array();
        foreach ( $imported_items as $item ) {
            if ( ! empty( $item['slug'] ) ) {
                $code   = isset( $item['code'] ) ? intval( $item['code'] ) : 301;
                $target = isset( $item['target'] ) ? $item['target'] : ( isset( $item['target_url'] ) ? $item['target_url'] : '' );
                $type   = isset( $item['type'] ) ? sanitize_text_field( $item['type'] ) : 'url';

                $valid_items[] = array(
                    'id'       => isset( $item['id'] ) ? sanitize_text_field( $item['id'] ) : uniqid(),
                    'slug'     => sanitize_title( untrailingslashit( trim( $item['slug'], '/' ) ) ),
                    'type'     => $type,
                    'target'   => 410 === $code ? '' : ( ( 'post' === $type ) ? intval( $target ) : esc_url_raw( $target ) ),
                    'code'     => $code,
                    'override' => ! empty( $item['override'] ) ? 1 : 0,
                    'hits'     => isset( $item['hits'] ) ? intval( $item['hits'] ) : 0,
                    'date'     => ! empty( $item['date'] ) ? sanitize_text_field( $item['date'] ) : current_time( 'mysql' ),
                );
            }
        }

        if ( empty( $valid_items ) ) {
            wp_send_json_error( 'No valid redirects found in file.' );
        }

        $current_redirects = get_option( $this->option_key, array() );
        $success_count = 0;
        $failed_count  = 0;
        $logs          = array();

        if ( 'overwrite' === $mode ) {
            $redirects     = $valid_items;
            $success_count = count( $valid_items );
            $logs[]        = 'Overwrote existing redirects with ' . count( $valid_items ) . ' items.';
        } else {
            $redirects = $current_redirects;
            foreach ( $valid_items as $new_item ) {
                $found = false;
                foreach ( $redirects as &$existing ) {
                    if ( strtolower( $existing['slug'] ) === strtolower( $new_item['slug'] ) ) {
                        if ( $update_existing ) {
                            $new_item['id']   = $existing['id'];
                            $new_item['hits'] = isset( $existing['hits'] ) ? $existing['hits'] : 0;
                            $existing         = $new_item;
                            $success_count++;
                            $logs[] = 'Updated existing redirect for /' . $new_item['slug'];
                        } else {
                            $failed_count++;
                            $logs[] = 'Skipped duplicate slug (no update): /' . $new_item['slug'];
                        }
                        $found = true;
                        break;
                    }
                }
                if ( ! $found ) {
                    $redirects[] = $new_item;
                    $success_count++;
                    $logs[] = 'Added new redirect for /' . $new_item['slug'];
                }
            }
        }

        update_option( $this->option_key, $redirects );
        wp_send_json_success( array(
            'success_count' => $success_count,
            'failed_count'  => $failed_count,
            'logs'          => $logs,
        ) );
    }

    public function ajax_audit_chains() {
        check_ajax_referer( 'romerema_chains_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( 'Permission denied' );

        require_once dirname( __FILE__ ) . '/class-romeo-chain-detector.php';
        $report = Romerema_Chain_Detector::audit_all_rules();
        wp_send_json_success( $report );
    }

    public function ajax_flatten_chain() {
        check_ajax_referer( 'romerema_chains_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( 'Permission denied' );

        $source = isset( $_POST['source'] ) ? sanitize_text_field( wp_unslash( $_POST['source'] ) ) : '';
        if ( empty( $source ) ) {
            wp_send_json_error( 'Source slug required.' );
        }

        require_once dirname( __FILE__ ) . '/class-romeo-chain-detector.php';
        $res = Romerema_Chain_Detector::flatten_chain( $source );
        if ( false !== $res ) {
            wp_send_json_success( $res );
        } else {
            wp_send_json_error( 'Could not flatten chain.' );
        }
    }

    public function ajax_flatten_all_chains() {
        check_ajax_referer( 'romerema_chains_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( 'Permission denied' );

        require_once dirname( __FILE__ ) . '/class-romeo-chain-detector.php';
        $res = Romerema_Chain_Detector::flatten_all_chains();
        wp_send_json_success( $res );
    }

    public function ajax_test_redirect() {
        check_ajax_referer( 'romerema_test_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( 'Permission denied' );

        $url = isset( $_POST['url'] ) ? sanitize_text_field( wp_unslash( $_POST['url'] ) ) : '';
        if ( empty( $url ) ) {
            wp_send_json_error( 'URL is required.' );
        }

        require_once dirname( __FILE__ ) . '/class-romeo-tester.php';
        $result = Romerema_Tester::test_url( $url );
        wp_send_json_success( $result );
    }

    public function ajax_get_404_logs() {
        check_ajax_referer( 'romerema_logs_404_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( 'Permission denied' );

        require_once dirname( __FILE__ ) . '/class-romeo-404-logger.php';
        $page    = isset( $_POST['page'] ) ? max( 1, intval( $_POST['page'] ) ) : 1;
        $search  = isset( $_POST['search'] ) ? sanitize_text_field( wp_unslash( $_POST['search'] ) ) : '';
        $sort    = isset( $_POST['sort'] ) ? sanitize_text_field( wp_unslash( $_POST['sort'] ) ) : 'last_seen|DESC';
        $parts   = explode( '|', $sort );
        $orderby = isset( $parts[0] ) ? $parts[0] : 'last_seen';
        $order   = isset( $parts[1] ) ? $parts[1] : 'DESC';

        $per_page = isset( $_POST['per_page'] ) ? max( 1, min( 100, intval( $_POST['per_page'] ) ) ) : 20;

        $data = Romerema_404_Logger::get_logs( array(
            'page'     => $page,
            'search'   => $search,
            'orderby'  => $orderby,
            'order'    => $order,
            'per_page' => $per_page,
        ) );

        wp_send_json_success( $data );
    }

    public function ajax_clear_404_logs() {
        check_ajax_referer( 'romerema_logs_404_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( 'Permission denied' );

        require_once dirname( __FILE__ ) . '/class-romeo-404-logger.php';
        Romerema_404_Logger::clear_all_logs();
        wp_send_json_success();
    }

    public function ajax_delete_404_log() {
        check_ajax_referer( 'romerema_logs_404_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( 'Permission denied' );

        $id = isset( $_POST['id'] ) ? intval( $_POST['id'] ) : 0;
        if ( $id <= 0 ) {
            wp_send_json_error( 'Invalid ID.' );
        }

        require_once dirname( __FILE__ ) . '/class-romeo-404-logger.php';
        Romerema_404_Logger::delete_log( $id );
        wp_send_json_success();
    }

    public function ajax_save_404_settings() {
        check_ajax_referer( 'romerema_logs_404_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( 'Permission denied' );

        $logging_enabled = isset( $_POST['logging_enabled'] ) && ( 'true' === $_POST['logging_enabled'] || '1' === $_POST['logging_enabled'] ) ? '1' : '0';
        $ignore_probes   = isset( $_POST['ignore_probes'] ) && ( 'true' === $_POST['ignore_probes'] || '1' === $_POST['ignore_probes'] ) ? '1' : '0';
        $prune_days      = isset( $_POST['prune_days'] ) ? max( 1, intval( $_POST['prune_days'] ) ) : 30;
        $custom_patterns = isset( $_POST['custom_patterns'] ) ? sanitize_textarea_field( wp_unslash( $_POST['custom_patterns'] ) ) : '';

        update_option( 'romeo_404_logging_enabled', $logging_enabled );
        update_option( 'romeo_404_ignore_probes', $ignore_probes );
        update_option( 'romeo_404_prune_days', $prune_days );
        update_option( 'romeo_404_custom_ignore_patterns', $custom_patterns );

        wp_send_json_success( __( 'Database safeguard settings saved successfully.', 'romeo-redirect-manager' ) );
    }

    public function ajax_check_conflict() {
        check_ajax_referer( 'romerema_check_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error();

        $slug = isset( $_POST['slug'] ) ? sanitize_title( wp_unslash( $_POST['slug'] ) ) : '';
        
        if ( empty( $slug ) ) wp_send_json_success( array( 'exists' => false ) );

        // Check if slug exists as a page or post
        // Using get_page_by_path is appropriate for hierarchical pages and flattened logic
        // But for generic posts, we might also want to query.
        // However, most redirects conflict with Pages.
        // Let's use a dual check.
        
        $exists = false;
        $url = '';
        
        // 1. Check Page by path
        $page = get_page_by_path( $slug );
        if ( $page ) {
            $exists = true;
            $url = get_permalink( $page->ID );
        } 
        
        // 2. Fallback: simple WP_Query for post_name (slug) - covers posts
        if ( ! $exists ) {
            $args = array(
                'name'        => $slug,
                'post_type'   => 'any',
                'post_status' => 'publish',
                'numberposts' => 1
            );
            $posts = get_posts($args);
            if($posts) {
                $exists = true;
                $url = get_permalink( $posts[0]->ID );
            }
        }

        wp_send_json_success( array( 'exists' => $exists, 'url' => $url ) );
    }

    public function ajax_save_404() {
        check_ajax_referer( 'romerema_save_404_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error();

        $type = isset( $_POST['type'] ) ? sanitize_text_field( wp_unslash( $_POST['type'] ) ) : 'url';
        
        // Initialize defaults
        $url = '';
        $post_id = 0;

        // Only populate relevant fields based on type
        if ( 'url' === $type ) {
            $url = isset( $_POST['url_404'] ) ? esc_url_raw( wp_unslash( $_POST['url_404'] ) ) : '';
        } elseif ( 'post' === $type ) {
            $post_id = isset( $_POST['target_post_id'] ) ? intval( wp_unslash( $_POST['target_post_id'] ) ) : 0;
        } 
        // If 'home', both remain default (empty/0)

        update_option( 'romeo_redirect_404_target', $url );
        update_option( 'romeo_redirect_404_type', $type );
        update_option( 'romeo_redirect_404_post_id', $post_id );
        
        wp_send_json_success();
    }

    public function ajax_toggle_404_enabled() {
        check_ajax_referer( 'romerema_toggle_404_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error();
        $enabled = isset( $_POST['enabled'] ) && ( $_POST['enabled'] === 'true' || $_POST['enabled'] === '1' ) ? '1' : '0';
        update_option( 'romeo_redirect_404_enabled', $enabled );
        wp_send_json_success( array( 'enabled' => $enabled === '1' ) );
    }

    public function ajax_toggle_override() {
        check_ajax_referer( 'romerema_save_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => 'Permission denied.' ) );
        }

        $id = isset( $_POST['id'] ) ? sanitize_text_field( wp_unslash( $_POST['id'] ) ) : '';
        $state = isset( $_POST['state'] ) ? sanitize_text_field( wp_unslash( $_POST['state'] ) ) : 'false';
        $override_val = ( $state === 'true' );

        if ( ! $id ) {
            wp_send_json_error( array( 'message' => 'Invalid ID' ) );
        }

        $redirects = get_option( $this->option_key, array() );
        $found = false;

        foreach ( $redirects as $key => $r ) {
            if ( $r['id'] === $id ) {
                $redirects[$key]['override'] = $override_val;
                $found = true;
                break;
            }
        }

        if ( $found ) {
            update_option( $this->option_key, $redirects );
            wp_send_json_success();
        } else {
            wp_send_json_error( array( 'message' => 'Redirect not found' ) );
        }
    }

    // ==========================================
    // DASHBOARD WIDGET
    // ==========================================

    public function register_dashboard_widget() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        wp_add_dashboard_widget(
            'romerema_dashboard_widget',
            __( 'Romeo Redirects', 'romeo-redirect-manager' ),
            array( $this, 'render_dashboard_widget' )
        );
    }

    public function render_dashboard_widget() {
        $redirects    = get_option( $this->option_key, array() );
        $total        = count( $redirects );
        $total_hits   = (int) array_sum( array_column( $redirects, 'hits' ) );
        $logo_url     = plugins_url( 'assets/images/icon.svg', dirname( __FILE__ ) . '/../romeo-redirect-manager.php' );
        $manage_url   = admin_url( 'admin.php?page=romeo-redirect-manager' );
        $new_url      = admin_url( 'admin.php?page=romeo-redirect-manager&rr_open=new' );
        $settings_url = admin_url( 'admin.php?page=romeo-redirect-manager-404' );
        $nonce        = wp_create_nonce( 'romerema_save_nonce' );

        // Count by type
        $url_count  = 0;
        $post_count = 0;
        foreach ( $redirects as $r ) {
            if ( 'post' === $r['type'] ) { $post_count++; } else { $url_count++; }
        }

        // Count by HTTP code
        $codes       = array( '301' => 0, '302' => 0, '307' => 0, '308' => 0, '410' => 0 );
        $code_colors = array( '301' => '#3b82f6', '302' => '#f59e0b', '307' => '#8b5cf6', '308' => '#ec4899', '410' => '#64748b' );
        foreach ( $redirects as $r ) {
            $code = (string) $r['code'];
            if ( isset( $codes[ $code ] ) ) { $codes[ $code ]++; }
        }

        // Recent (newest first) and Top by hits
        $recent   = array_slice( array_reverse( $redirects ), 0, 4 );
        $by_hits  = $redirects;
        usort( $by_hits, function( $a, $b ) { return (int)( $b['hits'] ?? 0 ) - (int)( $a['hits'] ?? 0 ); } );
        $top_hits = array_slice( $by_hits, 0, 4 );

        // 404 settings
        $r404_type   = get_option( 'romeo_redirect_404_type', '' );
        $r404_active = ! empty( $r404_type );
        ?>
        <div class="rr-dw" id="romerema_dashboard_widget">

            <!-- ══ Hero Banner ══ -->
            <div class="rr-dw-hero">
                <div class="rr-dw-hero-brand">
                    <img src="<?php echo esc_url( $logo_url ); ?>" alt="Romeo" class="rr-dw-logo">
                    <div>
                        <div class="rr-dw-hero-title">Romeo Redirects</div>
                        <div class="rr-dw-hero-sub">redirect manager</div>
                    </div>
                </div>
                <div class="rr-dw-hero-stats">
                    <div class="rr-dw-big-stat">
                        <span class="rr-dw-big-num" id="rr-dw-total-redirects"><?php echo esc_html( $this->format_big_number( $total ) ); ?></span>
                        <span class="rr-dw-big-lbl"><?php esc_html_e( 'Redirects', 'romeo-redirect-manager' ); ?></span>
                    </div>
                    <div class="rr-dw-big-stat">
                        <span class="rr-dw-big-num rr-dw-hits"><?php echo esc_html( $this->format_big_number( $total_hits ) ); ?></span>
                        <span class="rr-dw-big-lbl"><?php esc_html_e( 'Total Hits', 'romeo-redirect-manager' ); ?></span>
                    </div>
                </div>
            </div>

            <!-- ══ Quick-Add Section ══ -->
            <div class="rr-dw-quick-add">
                <div class="rr-dw-qa-label"><?php esc_html_e( 'Quick Add Link', 'romeo-redirect-manager' ); ?></div>
                
                <div class="rr-dw-qa-main-card">
                    <!-- Step 1: Source -->
                    <div class="rr-dw-qa-item">
                        <div class="rr-dw-qa-item-header"><?php esc_html_e( '1. From Source (Slug)', 'romeo-redirect-manager' ); ?></div>
                        <div class="rr-dw-qa-input-box">
                            <span class="rr-dw-qa-pfx rr-dw-slash">/</span>
                            <input type="text" id="rr-dw-slug" placeholder="<?php esc_attr_e( 'your-slug', 'romeo-redirect-manager' ); ?>" autocomplete="off">
                        </div>
                    </div>

                    <!-- Step 2: Destination -->
                    <div class="rr-dw-qa-item">
                        <div class="rr-dw-qa-item-header"><?php esc_html_e( '2. To Destination', 'romeo-redirect-manager' ); ?></div>
                        <div class="rr-dw-qa-flex-row">
                            <select id="rr-dw-type" class="rr-select type-sel">
                                <option value="url"><?php esc_html_e( 'External URL', 'romeo-redirect-manager' ); ?></option>
                                <option value="post"><?php esc_html_e( 'Internal Page', 'romeo-redirect-manager' ); ?></option>
                            </select>
                            <div class="rr-dw-qa-input-box" id="rr-dw-target-wrap">
                                <input type="text" id="rr-dw-url" placeholder="https://example.com">
                                <div id="rr-dw-post-selector" class="rr-dw-hidden">
                                    <input type="text" id="rr-dw-post-search" placeholder="<?php esc_attr_e( 'Search content...', 'romeo-redirect-manager' ); ?>" autocomplete="off">
                                    <div id="rr-dw-post-results" class="rr-dw-post-results rr-dw-hidden"></div>
                                    <input type="hidden" id="rr-dw-target-post-id">
                                </div>
                            </div>
                        </div>
                        <div id="rr-dw-selected-post-row" class="rr-dw-hidden">
                            <div id="rr-dw-selected-post" class="rr-dw-selected-post"></div>
                        </div>
                    </div>

                    <!-- Step 3: Actions -->
                    <div class="rr-dw-qa-action-footer">
                        <div class="rr-dw-qa-status-group">
                            <span class="rr-dw-qa-footer-lbl"><?php esc_html_e( 'Code:', 'romeo-redirect-manager' ); ?></span>
                            <select id="rr-dw-code" class="rr-select" style="max-width:120px;height:38px;">
                                <option value="301" selected>301</option>
                                <option value="302">302</option>
                                <option value="307">307</option>
                                <option value="308">308</option>
                                <option value="410">410</option>
                            </select>
                        </div>
                        <button id="rr-dw-qa-btn" class="rr-dw-qa-primary-btn" data-nonce="<?php echo esc_attr( $nonce ); ?>">
                            <span class="rr-dw-qa-btn-text"><?php esc_html_e( 'Add Redirect', 'romeo-redirect-manager' ); ?></span>
                            <span class="dashicons dashicons-arrow-right-alt2"></span>
                        </button>
                    </div>
                </div>
                <div id="rr-dw-qa-msg" class="rr-dw-qa-msg rr-dw-hidden"></div>
            </div>

            <?php if ( $total > 0 ) : ?>

            <!-- ══ Mini Stats Row ══ -->
            <div class="rr-dw-mini-stats">
                <div class="rr-dw-mini-stat"><span class="rr-dw-mini-num rr-c-url"><?php echo esc_html( number_format_i18n( $url_count ) ); ?></span><span class="rr-dw-mini-lbl"><?php esc_html_e( 'URL', 'romeo-redirect-manager' ); ?></span></div>
                <div class="rr-dw-mini-divider"></div>
                <div class="rr-dw-mini-stat"><span class="rr-dw-mini-num rr-c-page"><?php echo esc_html( number_format_i18n( $post_count ) ); ?></span><span class="rr-dw-mini-lbl"><?php esc_html_e( 'Page', 'romeo-redirect-manager' ); ?></span></div>
                <div class="rr-dw-mini-divider"></div>
                <?php foreach ( $codes as $code => $cnt ) : if ( $cnt === 0 ) continue; ?>
                <div class="rr-dw-mini-stat">
                    <span class="rr-dw-mini-dot" style="background:<?php echo esc_attr( $code_colors[ $code ] ); ?>;"></span>
                    <span class="rr-dw-mini-num" style="color:<?php echo esc_attr( $code_colors[ $code ] ); ?>;"><?php echo esc_html( number_format_i18n( $cnt ) ); ?></span>
                    <span class="rr-dw-mini-lbl"><?php echo esc_html( $code ); ?></span>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- ══ Code Breakdown Bars ══ -->
            <div class="rr-dw-toggle-hd" data-target="rr-dw-breakdown">
                <span><?php esc_html_e( 'Breakdown', 'romeo-redirect-manager' ); ?></span>
                <span class="dashicons dashicons-arrow-down-alt2"></span>
            </div>
            <div class="rr-dw-bars rr-dw-collapsible" id="rr-dw-breakdown">
                <?php foreach ( $codes as $code => $cnt ) :
                    if ( $cnt === 0 ) continue;
                    $pct = $total > 0 ? round( $cnt / $total * 100 ) : 0;
                ?>
                <div class="rr-dw-bar-row">
                    <span class="rr-dw-bar-code" style="color:<?php echo esc_attr( $code_colors[ $code ] ); ?>"><?php echo esc_html( $code ); ?></span>
                    <div class="rr-dw-bar-track">
                        <div class="rr-dw-bar-fill" style="width:<?php echo esc_attr( $pct ); ?>%;background:<?php echo esc_attr( $code_colors[ $code ] ); ?>"></div>
                    </div>
                    <span class="rr-dw-bar-cnt"><?php echo esc_html( $this->format_big_number( $cnt ) ); ?></span>
                    <span class="rr-dw-bar-pct"><?php echo esc_html( $pct ); ?>%</span>
                </div>
                <?php endforeach; ?>
            </div>
            <div class="rr-dw-sep-line"></div>

            <!-- ══ Top by Hits ══ -->
            <?php if ( $total_hits > 0 ) : ?>
            <div class="rr-dw-toggle-hd rr-dw-section-mt" data-target="rr-dw-hits">
                <span><?php esc_html_e( 'Top Hits', 'romeo-redirect-manager' ); ?></span>
                <span class="dashicons dashicons-arrow-down-alt2"></span>
            </div>
            <ul class="rr-dw-list rr-dw-collapsible" id="rr-dw-hits">
                <?php foreach ( $top_hits as $r ) :
                    $h = (int)( $r['hits'] ?? 0 ); if ( $h === 0 ) continue;
                    $code_s = (string) $r['code'];
                    $bw = round( $h / max(1,(int)$top_hits[0]['hits']) * 100 );
                ?>
                <li class="rr-dw-item">
                    <div class="rr-status-dot code-<?php echo esc_attr( $code_s ); ?>" style="margin-right: 2px;"></div>
                    <div class="rr-dw-item-slug-wrap">
                        <a href="<?php echo esc_url( $manage_url . '&rr_s=' . urlencode($r['slug']) ); ?>" class="rr-dw-slug" data-code="<?php echo esc_attr($code_s); ?>">
                            <span class="rr-dw-slug-text"><span class="rr-dw-slash">/</span><?php echo esc_html( $r['slug'] ); ?></span>
                            <span class="dashicons dashicons-external"></span>
                        </a>
                        <div class="rr-dw-hit-track"><div class="rr-dw-hit-fill" style="width:<?php echo esc_attr($bw); ?>%; background: var(--dot-color-<?php echo esc_attr($code_s); ?>);"></div></div>
                    </div>
                    <span class="rr-dw-hcount"><?php echo esc_html( $this->format_big_number( $h ) ); ?></span>
                </li>
                <?php endforeach; ?>
            </ul>
            <div class="rr-dw-sep-line"></div>
            <?php endif; ?>

            <!-- ══ Recently Added ══ -->
            <div class="rr-dw-toggle-hd rr-dw-section-mt" data-target="rr-dw-recent">
                <span><?php esc_html_e( 'Recently Added', 'romeo-redirect-manager' ); ?></span>
                <span class="dashicons dashicons-arrow-down-alt2"></span>
            </div>
            <div class="rr-dw-collapsible" id="rr-dw-recent">
                <ul class="rr-dw-list" id="rr-dw-recent-list">
                    <?php foreach ( $recent as $r ) :
                        $code_s = (string) $r['code'];
                        $tgt    = $r['target'];
                        if ( 'post' === $r['type'] ) {
                            $t   = get_the_title( $r['target'] );
                            $tgt = $t ? $t : __( 'Deleted', 'romeo-redirect-manager' );
                        }
                        $ds = isset( $r['date'] ) ? date_i18n( 'M j', strtotime( $r['date'] ) ) : '';
                    ?>
                    <li class="rr-dw-item">
                        <div class="rr-status-dot code-<?php echo esc_attr( $code_s ); ?>" style="margin-right: 2px;"></div>
                        <a href="<?php echo esc_url( $manage_url . '&rr_s=' . urlencode($r['slug']) ); ?>" class="rr-dw-slug" title="/<?php echo esc_attr( $r['slug'] ); ?>" data-code="<?php echo esc_attr($code_s); ?>">
                            <span class="rr-dw-slug-text"><span class="rr-dw-slash">/</span><?php echo esc_html( $r['slug'] ); ?></span>
                            <span class="dashicons dashicons-external"></span>
                        </a>
                        <span class="rr-dw-target" title="<?php echo esc_attr( $tgt ); ?>"><?php echo esc_html( $tgt ); ?></span>
                        <?php if ( $ds ) : ?><span class="rr-dw-date"><?php echo esc_html( $ds ); ?></span><?php endif; ?>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <!-- ══ 404 Status ══ -->
            <!-- 404 Status + Toggle -->
            <?php
            $r404_enabled = get_option( 'romeo_redirect_404_enabled', '1' );
            $r404_on      = $r404_enabled === '1';
            $toggle_nonce = wp_create_nonce( 'romerema_toggle_404_nonce' );
            ?>
            <div class="rr-dw-404 <?php echo $r404_on ? 'rr-dw-404-on' : 'rr-dw-404-off'; ?>" id="rr-dw-404-row">
                <span class="rr-dw-404-dot" id="rr-dw-404-dot"></span>
                <span id="rr-dw-404-label"><?php
                    if ( $r404_on && $r404_active ) {
                        esc_html_e( '404 handler active', 'romeo-redirect-manager' );
                        echo ' <span class="rr-dw-404-type">('. esc_html( $r404_type ) . ')</span>';
                    } elseif ( $r404_on && ! $r404_active ) {
                        esc_html_e( '404 on - no destination set', 'romeo-redirect-manager' );
                    } else {
                        esc_html_e( '404 handler off', 'romeo-redirect-manager' );
                    }
                ?></span>
                <div style="display:flex;align-items:center;gap:6px;margin-left:auto;">
                    <label class="rr-dw-toggle-wrap" title="Toggle 404 handler">
                        <input type="checkbox" id="rr-dw-404-toggle"
                            <?php checked( $r404_on ); ?>
                            data-nonce="<?php echo esc_attr( $toggle_nonce ); ?>"
                            style="position:absolute;opacity:0;width:0;height:0;">
                        <span class="rr-dw-toggle-track"><span class="rr-dw-toggle-thumb"></span></span>
                    </label>
                    <a href="<?php echo esc_url( $settings_url ); ?>" class="rr-dw-404-edit"><?php esc_html_e( 'Config', 'romeo-redirect-manager' ); ?></a>
                </div>
            </div>

            <!-- ══ Sitemap Status ══ -->
            <?php
            $sitemap_results = get_option( 'romeo_sitemap_scan_results', array() );
            $sitemap_issues  = isset( $sitemap_results['issues_count'] ) ? intval( $sitemap_results['issues_count'] ) : 0;
            $sitemap_total   = isset( $sitemap_results['total_urls'] ) ? intval( $sitemap_results['total_urls'] ) : 0;
            $sitemap_url_page = admin_url( 'admin.php?page=romeo-redirect-manager-sitemap' );
            ?>
            <div class="rr-dw-sitemap <?php echo $sitemap_issues > 0 ? 'rr-dw-sm-warn' : ( $sitemap_total > 0 ? 'rr-dw-sm-ok' : 'rr-dw-sm-none' ); ?>" style="display:flex; align-items:center; gap:8px; padding:8px 12px; border-radius:8px; margin-top:10px; font-size:12px;">
                <span class="dashicons <?php echo $sitemap_issues > 0 ? 'dashicons-warning' : ( $sitemap_total > 0 ? 'dashicons-yes-alt' : 'dashicons-admin-site-alt3' ); ?>" style="font-size:16px; width:16px; height:16px; color:<?php echo $sitemap_issues > 0 ? '#d97706' : ( $sitemap_total > 0 ? '#16a34a' : '#64748b' ); ?>;"></span>
                <span style="color:#1e293b; font-weight:500;"><?php
                    if ( $sitemap_issues > 0 ) {
                        printf( esc_html__( '%d sitemap issues detected', 'romeo-redirect-manager' ), $sitemap_issues );
                    } elseif ( $sitemap_total > 0 ) {
                        printf( esc_html__( 'Sitemap healthy (%d URLs clean)', 'romeo-redirect-manager' ), $sitemap_total );
                    } else {
                        esc_html_e( 'Sitemap not scanned yet', 'romeo-redirect-manager' );
                    }
                ?></span>
                <a href="<?php echo esc_url( $sitemap_url_page ); ?>" class="rr-dw-sm-link" style="margin-left:auto; font-weight:600; font-size:11.5px; text-decoration:none; color:#f0405f;">
                    <?php echo $sitemap_issues > 0 ? esc_html__( 'View Issues', 'romeo-redirect-manager' ) : esc_html__( 'Scan Sitemap', 'romeo-redirect-manager' ); ?>
                </a>
            </div>

            <?php endif; // $total > 0 ?>

            <!-- ══ Footer ══ -->
            <div class="rr-dw-footer">
                <a href="<?php echo esc_url( $manage_url ); ?>" class="rr-dw-foot-link">
                    <span class="dashicons dashicons-randomize"></span> <?php esc_html_e( 'All Redirects', 'romeo-redirect-manager' ); ?>
                </a>
                <a href="<?php echo esc_url( $sitemap_url_page ); ?>" class="rr-dw-foot-link">
                    <span class="dashicons dashicons-admin-site-alt3"></span> <?php esc_html_e( 'Sitemap Scanner', 'romeo-redirect-manager' ); ?>
                </a>
                <a href="<?php echo esc_url( $new_url ); ?>" class="rr-dw-foot-link rr-dw-foot-new">
                    <span class="dashicons dashicons-plus-alt2"></span> <?php esc_html_e( 'Create Redirect', 'romeo-redirect-manager' ); ?>
                </a>
            </div>

        </div><!-- .rr-dw -->

        <script>
        (function(){
            function escHtml(str) {
                return String(str == null ? '' : str)
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#39;');
            }

            // Custom Select for Widget
            function initWidgetSelects() {
                var widget = document.querySelector('.rr-dw');
                if (!widget) return;
                var selects = widget.querySelectorAll('select.rr-select:not(.rr-select-native)');
                
                selects.forEach(function(select) {
                    var wrapper = document.createElement('div');
                    wrapper.className = 'rr-select-custom ' + select.className;
                    if (select.id) wrapper.id = 'rr-select-custom-' + select.id;
                    select.parentNode.insertBefore(wrapper, select);
                    wrapper.appendChild(select);
                    select.classList.add('rr-select-native');

                    var trigger = document.createElement('div');
                    trigger.className = 'rr-select-trigger';
                    var initialText = select.options[select.selectedIndex] ? select.options[select.selectedIndex].text : 'Select...';
                    trigger.innerHTML = '<span class="rr-selected-text">' + initialText + '</span><span class="dashicons dashicons-arrow-down-alt2"></span>';
                    
                    if (['301','302','307','308','410'].includes(select.value)) {
                        trigger.setAttribute('data-code', select.value);
                    }
                    wrapper.appendChild(trigger);

                    var menu = document.createElement('div');
                    menu.className = 'rr-select-dropdown';
                    Array.from(select.options).forEach(function(option, idx) {
                        var optDiv = document.createElement('div');
                        optDiv.className = 'rr-select-option' + (select.selectedIndex === idx ? ' selected' : '');
                        optDiv.textContent = option.text;
                        optDiv.dataset.value = option.value;
                        optDiv.addEventListener('click', function(e) {
                            e.stopPropagation();
                            select.value = option.value;
                            trigger.querySelector('.rr-selected-text').textContent = option.text;
                            
                            if (['301','302','307','308','410'].includes(option.value)) {
                                trigger.setAttribute('data-code', option.value);
                            } else {
                                trigger.removeAttribute('data-code');
                            }

                            menu.classList.remove('show');
                            trigger.classList.remove('active');
                            menu.querySelectorAll('.rr-select-option').forEach(function(o) { o.classList.remove('selected'); });
                            optDiv.classList.add('selected');
                            select.dispatchEvent(new Event('change', { bubbles: true }));
                        });
                        menu.appendChild(optDiv);
                    });
                    wrapper.appendChild(menu);

                    trigger.addEventListener('click', function(e) {
                        e.stopPropagation();
                        document.querySelectorAll('.rr-select-dropdown.show').forEach(function(m) {
                            if (m !== menu) {
                                m.classList.remove('show');
                                m.previousSibling.classList.remove('active');
                            }
                        });
                        menu.classList.toggle('show');
                        trigger.classList.toggle('active');
                    });
                });
            }

            document.addEventListener('click', function() {
                document.querySelectorAll('.rr-select-dropdown.show').forEach(function(menu) {
                    menu.classList.remove('show');
                    menu.previousSibling.classList.remove('active');
                });
            });

            initWidgetSelects();

            var typeSelect = document.getElementById('rr-dw-type');
            var targetUrl = document.getElementById('rr-dw-url');
            var postSelector = document.getElementById('rr-dw-post-selector');
            var selectedPostRow = document.getElementById('rr-dw-selected-post-row');
            
            typeSelect.addEventListener('change', function() {
                if (this.value === 'url') {
                    targetUrl.classList.remove('rr-dw-hidden');
                    postSelector.classList.add('rr-dw-hidden');
                } else {
                    targetUrl.classList.add('rr-dw-hidden');
                    postSelector.classList.remove('rr-dw-hidden');
                }
            });

            // Post Search
            var postSearch = document.getElementById('rr-dw-post-search');
            var postResults = document.getElementById('rr-dw-post-results');
            var targetPostId = document.getElementById('rr-dw-target-post-id');
            var selectedPost = document.getElementById('rr-dw-selected-post');
            var searchTimer;

            postSearch.addEventListener('input', function() {
                clearTimeout(searchTimer);
                var q = this.value.trim();
                if (q.length < 2) {
                    postResults.classList.add('rr-dw-hidden');
                    return;
                }

                searchTimer = setTimeout(function() {
                    fetch(ajaxurl + '?action=romerema_search_posts&term=' + encodeURIComponent(q) + '&nonce=' + btn.dataset.nonce)
                    .then(function(r){ return r.json(); })
                    .then(function(r){
                        if (r.success && r.data.length) {
                            var html = '';
                            r.data.forEach(function(item) {
                                var capType = escHtml(item.type.charAt(0).toUpperCase() + item.type.slice(1));
                                var safeTitle = escHtml(item.title);
                                html += '<div class="rr-dw-post-item" data-id="'+escHtml(item.id)+'" data-title="'+safeTitle+'"><span class="ptype">'+capType+'</span> '+safeTitle+'</div>';
                            });
                            postResults.innerHTML = html;
                            postResults.classList.remove('rr-dw-hidden');
                        } else {
                            postResults.innerHTML = '<div class="rr-dw-post-item" style="cursor:default;opacity:0.6;">No results</div>';
                            postResults.classList.remove('rr-dw-hidden');
                        }
                    });
                }, 300);
            });

            postResults.addEventListener('click', function(e) {
                var item = e.target.closest('.rr-dw-post-item');
                if (!item || !item.dataset.id) return;
                
                targetPostId.value = item.dataset.id;
                selectedPost.innerHTML = '<span>' + escHtml(item.dataset.title) + '</span><span class="dashicons dashicons-no-alt remove-post"></span>';
                selectedPostRow.classList.remove('rr-dw-hidden');
                postSelector.classList.add('rr-dw-hidden');
                postResults.classList.add('rr-dw-hidden');
                postSearch.value = '';
            });

            selectedPostRow.addEventListener('click', function(e) {
                if (e.target.classList.contains('remove-post')) {
                    targetPostId.value = '';
                    selectedPostRow.classList.add('rr-dw-hidden');
                    postSelector.classList.remove('rr-dw-hidden');
                }
            });

            var btn = document.getElementById('rr-dw-qa-btn');
            if (!btn) return;
            btn.addEventListener('click', function() {
                var slug = document.getElementById('rr-dw-slug').value.trim().replace(/^\/+/, '');
                var type = typeSelect.value;
                var code = document.getElementById('rr-dw-code').value;
                var url  = targetUrl.value.trim();
                var pid  = targetPostId.value;
                var msg  = document.getElementById('rr-dw-qa-msg');
                var nonce = btn.dataset.nonce;

                if (!slug) { showMsg('Please enter a slug.', false); return; }
                if (code !== '410' && type === 'url' && !url) { showMsg('Please enter a target URL.', false); return; }
                if (code !== '410' && type === 'post' && !pid) { showMsg('Please select a page.', false); return; }

                // Auto-lowercase slug
                slug = slug.toLowerCase();
                if (type === 'url' && url) {
                    if (!/^https?:\/\//i.test(url)) url = 'https://' + url;
                }

                btn.disabled = true;
                btn.querySelector('.rr-dw-qa-btn-text').textContent = '...';

                var fd = new FormData();
                fd.append('action', 'romerema_save_redirect');
                fd.append('nonce', nonce);
                fd.append('slug', slug);
                fd.append('type', type);
                fd.append('target_url', url);
                fd.append('target_post_id', pid);
                fd.append('code', code);
                fd.append('override', 'false');

                fetch(ajaxurl, { method: 'POST', body: fd })
                .then(function(r){ return r.json(); })
                .then(function(r){
                    if (r.success) {
                        showMsg('✓ Redirect added!', true);
                        
                        // Dynamically update Recently Added list
                        var list = document.getElementById('rr-dw-recent-list');
                        if (list) {
                            var li = document.createElement('li');
                            li.className = 'rr-dw-item';
                            li.style.opacity = '0';
                            li.style.transform = 'translateY(-10px)';
                            li.style.transition = 'all 0.4s ease';
                            
                            var manageUrl = '<?php echo esc_js( $manage_url ); ?>';
                            var displayTarget = code === '410' ? '410 Gone' : ((type === 'post') ? selectedPost.querySelector('span').textContent : url);
                            var badgeClass = 'rr-dw-b' + escHtml(code);
                            var safeSlug = escHtml(slug);
                            var safeTarget = escHtml(displayTarget);
                            
                            var itemHtml = '<span class="rr-dw-badge ' + badgeClass + '">' + escHtml(code) + '</span>' +
                                           '<a href="' + manageUrl + '&rr_s=' + encodeURIComponent(slug) + '" class="rr-dw-slug" title="/' + safeSlug + '">' +
                                           '<span class="rr-dw-slug-text">/' + safeSlug + '</span><span class="dashicons dashicons-external"></span></a>' +
                                           '<span class="rr-dw-target" title="' + safeTarget + '">' + safeTarget + '</span>' +
                                           '<span class="rr-dw-date">Just now</span>';
                            li.innerHTML = itemHtml;
                            list.insertBefore(li, list.firstChild);
                            
                            if (list.children.length > 4) list.removeChild(list.lastChild);
                            
                            requestAnimationFrame(function(){
                                li.style.opacity = '1';
                                li.style.transform = 'translateY(0)';
                            });
                        }
                        
                        // Update total count
                        var totalEl = document.getElementById('rr-dw-total-redirects');
                        if (totalEl) {
                            var current = parseInt(totalEl.textContent.replace(/,/g, ''));
                            totalEl.textContent = (current + 1).toLocaleString();
                        }

                        // Reset fields
                        document.getElementById('rr-dw-slug').value = '';
                        targetUrl.value = '';
                        targetPostId.value = '';
                        selectedPostRow.classList.add('rr-dw-hidden');
                        if (type === 'post') postSelector.classList.remove('rr-dw-hidden');
                    } else {
                        showMsg(r.data || 'Error saving.', false);
                    }
                    btn.disabled = false;
                    btn.querySelector('.rr-dw-qa-btn-text').textContent = '<?php echo esc_js( __( 'Add', 'romeo-redirect-manager' ) ); ?>';
                })
                .catch(function(){
                    showMsg('Network error.', false);
                    btn.disabled = false;
                    btn.querySelector('.rr-dw-qa-btn-text').textContent = '<?php echo esc_js( __( 'Add', 'romeo-redirect-manager' ) ); ?>';
                });

                function showMsg(text, ok) {
                    msg.textContent = text;
                    msg.className = 'rr-dw-qa-msg ' + (ok ? 'rr-dw-qa-ok' : 'rr-dw-qa-err');
                    setTimeout(function(){ msg.className = 'rr-dw-qa-msg rr-dw-hidden'; }, 3500);
                }
            });

            // Add on Enter Support
            [document.getElementById('rr-dw-slug'), document.getElementById('rr-dw-url'), document.getElementById('rr-dw-post-search'), document.getElementById('rr-dw-type'), document.getElementById('rr-dw-code')].forEach(function(el){
                if (!el) return;
                el.addEventListener('keypress', function(e) {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        var btn = document.getElementById('rr-dw-qa-btn');
                        if (btn) btn.click();
                    }
                });
            });

            // Cookie Helpers
            function setRRCookie(name, value, days) {
                var expires = "";
                if (days) {
                    var date = new Date();
                    date.setTime(date.getTime() + (days * 24 * 60 * 60 * 1000));
                    expires = "; expires=" + date.toUTCString();
                }
                document.cookie = name + "=" + (value || "") + expires + "; path=/";
            }
            function getRRCookie(name) {
                var nameEQ = name + "=";
                var ca = document.cookie.split(';');
                for (var i = 0; i < ca.length; i++) {
                    var c = ca[i];
                    while (c.charAt(0) == ' ') c = c.substring(1, c.length);
                    if (c.indexOf(nameEQ) == 0) return c.substring(nameEQ.length, c.length);
                }
                return null;
            }

            // Collapsible Logic
            document.querySelectorAll('.rr-dw-toggle-hd').forEach(function(hd) {
                var targetId = hd.dataset.target;
                var target = document.getElementById(targetId);
                if (!target) return;

                // Load state
                if (getRRCookie('rr_dw_collapsed_' + targetId) === '1') {
                    target.classList.add('collapsed');
                    hd.classList.add('collapsed');
                }

                hd.addEventListener('click', function() {
                    var isCollapsed = target.classList.toggle('collapsed');
                    hd.classList.toggle('collapsed');
                    setRRCookie('rr_dw_collapsed_' + targetId, isCollapsed ? '1' : '0', 30);
                });
            });
        })();

            // 404 Toggle
            (function() {
                var toggle = document.getElementById('rr-dw-404-toggle');
                if (!toggle) return;
                toggle.addEventListener('change', function() {
                    var enabled = toggle.checked;
                    var row = document.getElementById('rr-dw-404-row');
                    var label = document.getElementById('rr-dw-404-label');
                    var dot = document.getElementById('rr-dw-404-dot');
                    var fd = new FormData();
                    fd.append('action', 'romerema_toggle_404');
                    fd.append('nonce', toggle.dataset.nonce);
                    fd.append('enabled', enabled ? 'true' : 'false');
                    fetch(ajaxurl, { method: 'POST', body: fd })
                    .then(function(r) { return r.json(); })
                    .then(function(r) {
                        if (r.success) {
                            if (row) {
                                row.className = 'rr-dw-404 ' + (enabled ? 'rr-dw-404-on' : 'rr-dw-404-off');
                            }
                            if (label) {
                                label.textContent = enabled ? '404 handler active' : '404 handler off';
                            }
                        } else {
                            toggle.checked = !enabled; // revert
                        }
                    })
                    .catch(function() { toggle.checked = !enabled; });
                });
            })();
        </script>
        <?php
    }

    private function format_big_number( $n ) {
        $n = (int) $n;
        if ( $n >= 1000000000 ) {
            return round( $n / 1000000000, 1 ) . 'B+';
        }
        if ( $n >= 1000000 ) {
            return round( $n / 1000000, 1 ) . 'M+';
        }
        if ( $n >= 1000 ) {
            return round( $n / 1000, 1 ) . 'k';
        }
        return number_format_i18n( $n );
    }
}
