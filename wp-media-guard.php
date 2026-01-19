<?php
/**
 * Plugin Name: WP Media Guard
 * Description: Hotlink protection, thumbnail watermark/blur, and media review workflow.
 * Version: 0.1.0
 * Author: WP Media Guard Team
 * Author URI: https://example.com
 * Plugin URI: https://example.com/wp-media-guard
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: wp-media-guard
 * Domain Path: /languages
 * Requires at least: 6.0
 * Requires PHP: 8.0
 *
 * @package WPMediaGuard
 */

namespace WPMediaGuard;

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Define plugin constants.
define( 'WPMG_VERSION', '0.1.0' );
define( 'WPMG_PLUGIN_FILE', __FILE__ );
define( 'WPMG_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'WPMG_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'WPMG_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

// Autoloader.
spl_autoload_register( function ( $class ) {
	// Only autoload classes in our namespace.
	if ( strpos( $class, 'WPMediaGuard\\' ) !== 0 ) {
		return;
	}

	// Convert namespace to file path.
	$class = str_replace( 'WPMediaGuard\\', '', $class );
	$class = str_replace( '\\', DIRECTORY_SEPARATOR, $class );
	$file  = WPMG_PLUGIN_DIR . 'includes/' . $class . '.php';

	if ( file_exists( $file ) ) {
		require_once $file;
	}
} );

// Initialize the plugin.
add_action( 'plugins_loaded', function () {
	// Load text domain for translations.
	load_plugin_textdomain( 'wp-media-guard', false, dirname( WPMG_PLUGIN_BASENAME ) . '/languages' );

	// Boot the plugin.
	Plugin::instance();
} );

// Activation hook.
register_activation_hook( __FILE__, function () {
	// Set default options on activation.
	$defaults = [
		'hotlink_protection_enabled' => true,
		'hotlink_allowlist'          => wp_parse_url( home_url(), PHP_URL_HOST ),
		'hotlink_allow_empty_referer' => true,
		'watermark_mode'             => 'off',
		'watermark_opacity'          => 50,
		'watermark_position'         => 'bottom-right',
		'blur_strength'              => 5,
		'logging_enabled'            => true,
		'default_review_status'      => 'pending',
	];

	foreach ( $defaults as $key => $value ) {
		if ( get_option( 'wpmg_' . $key ) === false ) {
			add_option( 'wpmg_' . $key, $value );
		}
	}

	// Flush rewrite rules.
	flush_rewrite_rules();
} );

// Deactivation hook.
register_deactivation_hook( __FILE__, function () {
	flush_rewrite_rules();
} );
