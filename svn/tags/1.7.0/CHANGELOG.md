# Changelog

## 1.7.0 - 2026-12-22
### 🚀 WordPress 7.2 Compatibility, 404 Intelligence, Chain Audit, Tester & WP-CLI

This major feature release updates compatibility for WordPress 7.2 and brings enterprise redirect management, diagnostics, and automation tools directly into Romeo Redirect Manager.

#### ✨ New Features
- **HTTP `410 Gone` Support**: Serve native `410 Gone` responses for permanently removed content, complete with Dashboard Widget stats and quick-add support.
- **404 Error Intelligence & Logs**: Dedicated `wp_romeo_404_logs` table with hit aggregation, built-in bot-probe/scanner filtering, custom ignore patterns, and daily WP-Cron auto-pruning.
- **Redirect Chain & Loop Audit**: Automatically detect multi-hop redirect chains (`A → B → C`) and infinite circular loops, with one-click single or bulk flattening.
- **Redirect Tester & Debugger**: Interactive modal simulating URL normalization, physical content conflict checks, rule matching, 404 fallback routing, and full chain tracing.
- **CSV Export & Live Import Preview**: Export rules to CSV or JSON, and preview diffs (`new` / `update` / `identical`) before committing imports.
- **WP-CLI Commands**: Full CLI suite under `wp romeo` (`list`, `add`, `delete`, `test`, `chains`, `export`, `import`, `log-404`).

#### 🎨 UI & Design Polish
- **Open Hairline Metric Strips**: Replaced boxed KPI card grids on **404 Settings**, **Chain & Loop Audit**, and **404 Logs** with clean, hairline-divided horizontal summary strips (`.rr-stat-strip`).
- **Cleaner Typography & Labels**: Converted all-caps tracked micro-labels and headings to sentence/title case, removed emoji prefixes and decorative trailing arrows (`→`) from status text and buttons, and dropped the `Auto-Optimized` pill badge.
- **Restrained Visual Polish**: Replaced thick left accent borders on summary chips with uniform hairline borders and dots, removed infinite bouncing/pulsing hover animations on header icons, and standardized `410 Gone` on slate `#64748b` across all views.

#### 🔒 Security & Bug Fixes
- **Authorization Hardening**: Added missing `manage_options` capability check and `wp_unslash()` to `ajax_toggle_override()`.
- **XSS Hardening**: Added `escHtml()` escaping in Dashboard Widget inline JS when rendering post search results and newly added redirects.
- **410 Double Hit-Count Fix**: Removed duplicate hit-counter increment and redundant `update_option()` write on `410 Gone` rules.
- **Action Link Fix**: Corrected broken Plugins-page Sitemap Scanner link (`romeo-redirect-manager-sitemap`).
- **404 Pruning Timezone Alignment**: Updated `Romerema_404_Logger::prune_logs()` to compare against WordPress `current_time( 'mysql' )` instead of DB server `NOW()`.
- **Multisite Safety**: Guarded `is_plugin_active_for_network()` with `wp-admin/includes/plugin.php` inclusion in `romerema_on_new_blog()`.
- **Sitemap Scanner Modernization**: Replaced `parse_url()`/`extract()` in `resolve_relative_url()` with `wp_parse_url()` and empty-string guarding.
- **Uninstall Cleanup**: Added `romeo_404_db_version` to `uninstall.php` cleanup list.
- **WP-CLI Output Fix**: Replaced literal `&rarr;` HTML entity with `->` in `wp romeo add`.
- **WordPress 7.2 Readiness**: Bumped version constants, `Tested up to`, badges, and fallback User-Agent/asset versions to `1.7.0` / WordPress `7.2`.

## 1.6.3 - 2026-08-29
### 🚀 WordPress 7.1 Compatibility & Engine Optimization

This maintenance release validates and certifies complete compatibility with WordPress 7.1, optimizes dynamic asset cache busting, and updates developer translation templates.

#### ✨ Compatibility & Engine Improvements
- **WordPress 7.1 Compatibility**: Tested, validated, and verified compatibility with the latest WordPress 7.1 release and PHP 8.x.
- **Asset Cache Invalidation**: Replaced static script and stylesheet version numbers with dynamic `ROMEREMA_VERSION` constant binding to ensure browser and CDN caches immediately update after plugin upgrades.
- **User-Agent Header Alignment**: Synchronized fallback User-Agent telemetry in the XML Sitemap Scanner to the latest release version.
- **i18n Template Sync**: Updated gettext POT translation template metadata and headers for v1.6.3.
- **Documentation & Release Artifacts**: Updated download URLs, release badges, SVN trunk/tags, and installation instructions for v1.6.3.

## 1.6.2 - 2026-08-27
### 🏛️ WordPress Standard Compliance & Plugin Architecture

This update introduces full compliance with the WordPress Plugin Handbook, WordPress Coding Standards (WPCS), and official WordPress.org directory standards.

#### ✨ Core Architectural Improvements
- **Clean Uninstallation Lifecycle**: Added `uninstall.php` for complete database option and transient cleanup upon plugin deletion, with full support for both single-site and WordPress Multisite network installations.
- **Main Plugin File Standards**: Added complete standard plugin header metadata (`Plugin URI`, `Requires at least`, `Requires PHP`, `Domain Path`, `License URI`), standardized plugin path and URL constants, activation/deactivation hooks, and action/row meta links (`Settings`, `Sitemap Scanner`, `Documentation`, `Support`, `Donate`).
- **Internationalization (i18n)**: Added `languages/` directory with gettext POT template `languages/romeo-redirect-manager.pot` and automatic textdomain loading via `load_plugin_textdomain`.
- **Directory Access Security**: Added `index.php` security files (`// Silence is golden.`) across all directories.
- **Developer Tooling & Code Quality**: Added `composer.json`, `phpcs.xml.dist` (WordPress Coding Standards ruleset), `.editorconfig`, `.gitattributes`, and updated `.distignore` for clean package distribution.

## 1.6.1 - 2026-08-19
### 🎯 Destination URL Case Preservation & Canvas Selection Bound Clamping

This maintenance and reliability release resolves case-sensitivity handling for destination URLs and refines drag-to-select boundary handling.

#### 🛠 Improvements & Bugfixes
- **URL Case Preservation**: Fixed an issue where uppercase characters in destination URLs (such as case-sensitive GitHub repositories, YouTube video parameters, and external paths) were automatically lowercased upon creation or editing.
- **Drag-to-Select Boundary Clamping**: Prevented the lasso selection box from expanding outside the horizontal canvas boundaries during multi-select operations and eliminated unwanted horizontal auto-scrolling.
- **404 Destination Integrity**: Ensured fallback custom URLs configured in the 404 Error Auto-Handler preserve exact letter casing.
- **Widget Quick Add Refinement**: Aligned the WordPress dashboard widget quick-add input to preserve casing while maintaining case-insensitive protocol checks.
- **Documentation & Visual Assets**: Corrected and synchronized all visual tour screenshots and descriptive metadata across readme documentation.

## 1.6.0 - 2026-08-15
### 🗺️ XML Sitemap Scanner & Full Mobile Overhaul (WordPress 7.0.4 Ready)

This major release introduces automated XML Sitemap scanning and link health auditing, single-click redirect auto-healing, and a full mobile responsive design.

#### ✨ New Features
- **XML Sitemap Scanner & Auditor**: Automatically audit WordPress and third-party XML sitemaps to detect 404 broken links, 301/302 redirects, redirect chains, external domain leaks, and duplicate destinations.
- **Smart Auto Adaptive Scan Speed**: Client-side adaptive batch calculation and latency throttling that dynamically adjusts scan requests to keep server load near zero across shared, VPS, and cloud hosts.
- **One-Click Auto-Fix**: Instantly create redirects for flagged sitemap issues directly from issue cards with auto-healing and normalization.
- **Auto-Closing Admin Notices**: Real-time notifications automatically update and dismiss themselves once all detected sitemap errors are resolved.

#### 🛠 Improvements & Fixes
- **WordPress 7.0.4 Compatibility**: Fully tested, validated, and certified compatible with WordPress 7.0.4 and PHP 8.x.
- **Complete Mobile & Tablet Responsiveness**: Re-engineered headers, creator panels, toolbars, and action buttons for fluid responsiveness on mobile phones and tablets.
- **Standardized UI Typography & Dashicons**: Replaced raw emoji dropdown glyphs with clean, sharp typography, standardized 16px Dashicon dimensions, and consistent gap spacing across all views.
- **Dashboard Widget Enhancement**: Added real-time sitemap health status indicators, responsive layout adjustments, and smooth iOS toggle switches.
- **Unified 404 Auto-Handler**: Segmented fallback selector and prominent toggle state handling for error capture.

## 1.5.2 - 2026-05-21
### 🧪 WordPress 7.0 Compatibility Update

This update ensures compatibility with the upcoming WordPress 7.0 release.

#### 🛠 Improvements
- **WordPress 7.0 Compatibility**: Updated "Tested up to" compatibility header to `7.0`.
- **PHP Requirements**: Verified compatibility with PHP 7.4 through PHP 8.x.

## 1.5.1 - 2026-03-16
### 🧪 Dashboard Widget & Pro UI Refinements

This major refinement update elevates the Dashboard Widget to match the premium aesthetics of the main plugin and introduces smart scaling features.

#### ✨ New Features
- **Premium Custom Selects**: The Dashboard Widget now uses the high-end custom select system for Destination Type and Redirect Code, featuring smooth transitions and shadow-enhanced floating menus.
- **Dynamic Branded Slashes**: Forward slashes `/` in the widget and management grid are now dynamically color-coded based on the redirect status (Blue for 301, Amber for 302, Purple for 307, Pink for 308).
- **Persistent Widget Sections**: Sections like "Top Hits" and "Recently Added" are now retractable and remember their state across sessions using cookie-reliant persistence.
- **Smart "Select All" Toggle**: Improved bulk management logic—clicking "Select All" now toggles selection, allowing you to quickly deselect all visible items.

#### 🛠 Improvements
- **"Big Number" Scaling**: Implemented human-readable number formatting (e.g., `250k`, `10M+`) for hit counts and redirect totals to ensure the UI stays clean even with millions of hits.
- **Robust Slug Truncation**: Perfected text truncation for long URLs in both the widget and main cards, ensuring external link icons remain accessible on hover.
- **Pixel-Perfect Alignment**: Resolved micro-alignment issues in custom selects, ensuring chevrons and status dots are perfectly centered.
- **Redirect Focus**: The `rr_s` parameter now handles partial matches and auto-scrolls to the focused redirect card.
- **Integrated Search Links**: Clicking any redirect in the widget takes you directly to the filtered result in the main manager.

## 1.5.0 - 2026-03-16
### 🛡️ Smart Validation & UX Refinements

This release focuses on data integrity with automatic protocol detection and significant mobile UX improvements for the 404 management system.

#### ✨ New Features
- **Smart Protocol Auto-Fill**: Target URLs now automatically receive `https://` if entered without a protocol, reducing configuration errors.
- **Improved 404 Mobile UX**: Completely redesigned segmented control for small screens. Buttons now stack vertically with clearer touch targets to prevent mis-clicks.

#### 🛠 Improvements
- **SEO Optimization**: Updated plugin metadata, tags, and descriptive copy to improve search visibility on WordPress.org.
- **Clean UI**: Removed distracting hover animations from the "Status Codes" informational guide.
- **Version Bump**: Full system update to v1.5.0.

## 1.4.0 - 2026-03-09
### � Dashboard Widget & Advanced Sorting

This release introduces comprehensive sorting capabilities right from the dashboard, mobile list-view visual improvements, and a brand new beautiful WordPress Dashboard Widget.

#### ✨ New Features
- **Dashboard Widget**: A responsive, branded widget directly on the main WordPress dashboard gives you a bird's-eye view. Quickly toggle the 404 handler, click straightforward creation links, and monitor recent hits / captured 404s.
- **Advanced Sorting**: Added a new dropdown allowing you to instantly sort your redirect list by Name (A-Z), Most Hits, Internal Pages First, Internal Posts First, External Sites First, or Newest First.
- **Smart Data Attributes**: Redirect cards now dynamically track post types and hit numbers for instantaneous client-side sorting without page reloads.

#### 🛠 Improvements
- **Mobile List View Refinement**: Adjusted the `.list-view` flex wrapping on mobile portrait screens, ensuring that status tags, hit counts, and date badges align perfectly wrapping to a second row instead of crowding together.
- **Animation Cleanup**: Stripped out residual inline animation styles post-save, ensuring that CSS hover states (lift and border highlights) function perfectly on newly created or updated cards. 

## 1.3.1 - 2026-03-05
### 🎭 The "App-Grade" UX/UI Overhaul

This major release transforms the Redirects dashboard into a truly high-end application experience with custom components and refined aesthetics.

#### ✨ New Features
- **Custom-Engineered Select Menus**: Replaced generic browser dropdowns with a high-end, custom selection component featuring smooth "pop" transitions, elevated floating menus, and a premium 14px radius.
- **Unified Field Units**: Form groups (like Source Slug) are now treated as single cohesive interactive units for a cleaner, professional "dashboard" feel.
- **Sophisticated Dark Theme**: Updated primary action buttons (Save Redirect, Save 404 Settings) and segmented controls to a sleek, modern dark tone (#151515).

#### 🛠 Improvements
- **Refined Icon States**: Card actions (Edit, Copy, Open) now feature a sophisticated dark hover state while preserving the distinctive red for Delete.
- **Mobile-Specific Luxury**:
  - **Auto-Zoom Prevention**: Inputs now use 16px fonts on mobile to prevent intrusive browser zooming.
  - **Enhanced Touch Targets**: All interactive elements resized and realigned for a perfect handheld experience.
- **Modernized Segmented Controls**: Sleek, iOS-inspired dark segmented controls for all settings toggles.
- **Fluid Transitions**: Added micro-animations to chevrons, menus, and focus states for enhanced user feedback.
- **Performance & Cleanup**: Consolidated CSS and optimized the custom select system for near-zero impact on load times.

## 1.2.1 - 2026-01-30
### 🎨 Major UX/UI Refinements & Features

This release focuses on usability, sorting visibility, and "Quality of Life" improvements requested by power users.

#### ✨ New Features
- **Override Mode**: Force the redirect to take precedence over the existing page.
- **Copy Actions**: Added one-click copy buttons for both Source Slugs and Target URLs on every card.
- **Improved 404 Settings**:
  - Replaced search input with a clear dropdown for Page selection.
  - Added strict cleanup logic to prevent conflicting redirect rules.
  - "To Homepage" is now the default clear option.

#### 🛠 Improvements
- **Grid Layout**: Switched from Masonry (Column-fill) to a standard **Left-to-Right Grid**. This significantly improves readability of sorted items.
- **Rebranding**: Simplified plugin name in admin menu to "**Redirects**" for a cleaner, native feel.

## 1.1.1 - 2025-12-28
### 🚀 Major Feature: Import/Export & Power User Tools

We are excited to bring you a massive update focused on productivity and data management!

#### ✨ New Features
- 🔄 **Import/Export System**: Easily backup your redirects or migrate them between sites. Includes smart "Merge" or "Overwrite" options.
- 📦 **Bulk Actions**: Added a "Select All" button to quickly manage hundreds of redirects at once.
- ⌨️ **Keyboard Shortcuts**: Work faster! Press `Enter` to save or `Ctrl+Enter` to quick-save from anywhere in the form.

#### 🛠 Improvements
- ⚡ **Optimized Import**: Smarter handling of bulk imports, now tracking-free (no hits/IDs) for cleaner data.
- 📱 **Mobile Refinements**: Removed complex import/export buttons on mobile for a cleaner, focused experience.
- 🐛 **Bug Fixes**: Polished mobile layout and fixed responsive design glitches.

## 1.0.0 - 2025-12-27
### 🚀 1.0.0: The Modern Era of Redirects is Here!

We are thrilled to introduce Romeo Redirect Manager — a powerful, lightweight, and stunningly designed solution to manage your WordPress redirects. Say goodbye to clunky, outdated tables and hello to a beautiful Card UI workflow.

#### ✨ Key Features

- 🎨 **Stunning Card Interface**: Manage your redirects with a visual, touch-friendly card layout that feels like a modern app, not a database table.
- 🔗 **Full 308 Redirect Support**: Future-proof your SEO! We fully support modern 308 Permanent Redirects (which preserve request methods) alongside standard 301, 302, and 307.
- ⚡ **Instant Search & Filtering**: Find any redirect in milliseconds. Filter by slug or target URL instantly as you type.
- 🧠 **Smart Internal Linking**: Don't copy-paste URLs. Our built-in autocomplete lets you search and link directly to your existing Posts and Pages.
- 📊 **Live Hit Counter**: Track performance effortlessly. Every card displays a live "Hit Count" so you know exactly which links are driving traffic.
- 📱 **Fully Responsive**: Manage your redirects from anywhere. The interface adapts perfectly to desktops, tablets, and mobile phones.
- 🚀 **Zero Bloat**: Built with native JavaScript and optimized database queries. No heavy frameworks, no slowdowns.
