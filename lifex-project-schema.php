<?php
/**
 * Plugin Name: LifeX Project Schema
 * Description: Connects gallery projects, service pages and location pages to the local business in Rank Math's schema, and links projects to their service pages.
 * Version:     1.6.0
 * Author:      LifeX Marketing
 * Author URI:  https://lifexmarketing.com
 * License:     GPL-3.0
 * Update URI:  https://github.com/lifexmarketing/fieldproof
 * Text Domain: lifex-project-schema
 * Requires at least: 6.0
 * Tested up to: 7.2
 * Requires PHP: 8.0
 */

defined( 'ABSPATH' ) || exit;

define( 'LXPS_FILE', __FILE__ );

require_once __DIR__ . '/includes/class-config.php';
require_once __DIR__ . '/includes/class-schema.php';
require_once __DIR__ . '/includes/class-authors.php';
require_once __DIR__ . '/includes/class-links.php';
require_once __DIR__ . '/includes/class-updates.php';
require_once __DIR__ . '/includes/class-overview.php';
require_once __DIR__ . '/includes/class-settings-page.php';

add_action( 'plugins_loaded', function (): void {
    new LXPS_Schema();
    new LXPS_Authors();
    new LXPS_Links();
    new LXPS_Updates(); // Not only in wp-admin: WordPress also checks for updates in the background.
    if ( is_admin() ) {
        new LXPS_Settings_Page();
    }
} );
