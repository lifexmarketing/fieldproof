<?php
/**
 * Plugin Name: LifeX Project Schema
 * Description: Connects gallery projects, service pages and location pages to the local business in Rank Math's schema.
 * Version:     1.0.0
 * Author:      LifeX Marketing
 * Author URI:  https://lifexmarketing.com
 * License:     GPL-3.0
 * Text Domain: lifex-project-schema
 * Requires at least: 6.0
 * Requires PHP: 8.0
 */

defined( 'ABSPATH' ) || exit;

define( 'LXPS_FILE', __FILE__ );

require_once __DIR__ . '/includes/class-config.php';
require_once __DIR__ . '/includes/class-schema.php';
require_once __DIR__ . '/includes/class-settings-page.php';

add_action( 'plugins_loaded', function (): void {
    new LXPS_Schema();
    if ( is_admin() ) {
        new LXPS_Settings_Page();
    }
} );
