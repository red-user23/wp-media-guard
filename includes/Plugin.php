<?php
/**
 * Main Plugin Bootstrap Class
 *
 * @package WPMediaGuard
 */

namespace WPMediaGuard;

use WPMediaGuard\Admin\SettingsPage;
use WPMediaGuard\Admin\ReviewPage;
use WPMediaGuard\Services\HotlinkProtection;
use WPMediaGuard\Services\WatermarkService;
use WPMediaGuard\Services\UploadLogger;

/**
 * Main plugin class - singleton pattern.
 */
class Plugin {
	/**
	 * Plugin instance.
	 *
	 * @var Plugin
	 */
	private static $instance = null;

	/**
	 * Hotlink protection service.
	 *
	 * @var HotlinkProtection
	 */
	private $hotlink_protection;

	/**
	 * Watermark service.
	 *
	 * @var WatermarkService
	 */
	private $watermark_service;

	/**
	 * Upload logger service.
	 *
	 * @var UploadLogger
	 */
	private $upload_logger;

	/**
	 * Settings page.
	 *
	 * @var SettingsPage
	 */
	private $settings_page;

	/**
	 * Review page.
	 *
	 * @var ReviewPage
	 */
	private $review_page;

	/**
	 * Get plugin instance (singleton).
	 *
	 * @return Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Constructor - initialize services.
	 */
	private function __construct() {
		$this->init_services();
		$this->init_admin();
		$this->init_hooks();
	}

	/**
	 * Initialize services.
	 */
	private function init_services() {
		$this->hotlink_protection = new HotlinkProtection();
		$this->watermark_service  = new WatermarkService();
		$this->upload_logger      = new UploadLogger();
	}

	/**
	 * Initialize admin pages.
	 */
	private function init_admin() {
		if ( is_admin() ) {
			$this->settings_page = new SettingsPage();
			$this->review_page   = new ReviewPage();
		}
	}

	/**
	 * Initialize WordPress hooks.
	 */
	private function init_hooks() {
		// Add settings link to plugins page.
		add_filter(
			'plugin_action_links_' . WPMG_PLUGIN_BASENAME,
			[ $this, 'add_settings_link' ]
		);
	}

	/**
	 * Add settings link to plugin actions.
	 *
	 * @param array $links Existing links.
	 * @return array Modified links.
	 */
	public function add_settings_link( $links ) {
		$settings_link = sprintf(
			'<a href="%s">%s</a>',
			admin_url( 'options-general.php?page=wp-media-guard' ),
			esc_html__( 'Settings', 'wp-media-guard' )
		);

		array_unshift( $links, $settings_link );

		return $links;
	}

	/**
	 * Get hotlink protection service.
	 *
	 * @return HotlinkProtection
	 */
	public function get_hotlink_protection() {
		return $this->hotlink_protection;
	}

	/**
	 * Get watermark service.
	 *
	 * @return WatermarkService
	 */
	public function get_watermark_service() {
		return $this->watermark_service;
	}

	/**
	 * Get upload logger service.
	 *
	 * @return UploadLogger
	 */
	public function get_upload_logger() {
		return $this->upload_logger;
	}
}
