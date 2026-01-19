<?php
/**
 * Hotlink Protection Service
 *
 * @package WPMediaGuard
 */

namespace WPMediaGuard\Services;

/**
 * Handles hotlink protection for media files.
 */
class HotlinkProtection {
	/**
	 * Constructor - register hooks.
	 */
	public function __construct() {
		add_action( 'template_redirect', [ $this, 'check_hotlink' ], 1 );
	}

	/**
	 * Check if the current request is a hotlink attempt.
	 */
	public function check_hotlink() {
		// Only proceed if hotlink protection is enabled.
		if ( ! get_option( 'wpmg_hotlink_protection_enabled', true ) ) {
			return;
		}

		// Check if this is a request to an image file in uploads.
		if ( ! $this->is_media_request() ) {
			return;
		}

		// Get the referer.
		$referer = isset( $_SERVER['HTTP_REFERER'] ) ? $_SERVER['HTTP_REFERER'] : '';

		// Handle empty referer.
		if ( empty( $referer ) ) {
			$allow_empty = get_option( 'wpmg_hotlink_allow_empty_referer', true );
			if ( $allow_empty ) {
				return;
			}
			// Block empty referer if not allowed.
			$this->block_request();
			return;
		}

		// Parse referer host.
		$referer_host = wp_parse_url( $referer, PHP_URL_HOST );

		if ( ! $referer_host ) {
			$this->block_request();
			return;
		}

		// Check if referer is in allowlist.
		if ( $this->is_allowed_host( $referer_host ) ) {
			return;
		}

		// Block the request.
		$this->block_request();
	}

	/**
	 * Check if the current request is for a media file.
	 *
	 * @return bool
	 */
	private function is_media_request() {
		// Get the request URI.
		$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? $_SERVER['REQUEST_URI'] : '';

		if ( empty( $request_uri ) ) {
			return false;
		}

		// Get uploads directory info.
		$upload_dir = wp_upload_dir();
		$upload_baseurl = wp_parse_url( $upload_dir['baseurl'], PHP_URL_PATH );

		// Check if request is for uploads directory.
		if ( strpos( $request_uri, $upload_baseurl ) !== 0 ) {
			return false;
		}

		// Check file extension.
		$allowed_extensions = [ 'jpg', 'jpeg', 'png', 'gif', 'webp' ];
		$extension = strtolower( pathinfo( $request_uri, PATHINFO_EXTENSION ) );

		return in_array( $extension, $allowed_extensions, true );
	}

	/**
	 * Check if a host is in the allowlist.
	 *
	 * @param string $host Host to check.
	 * @return bool
	 */
	private function is_allowed_host( $host ) {
		// Get current site host.
		$current_host = wp_parse_url( home_url(), PHP_URL_HOST );

		// Always allow current site.
		if ( $host === $current_host ) {
			return true;
		}

		// Get allowlist from settings.
		$allowlist = get_option( 'wpmg_hotlink_allowlist', '' );

		if ( empty( $allowlist ) ) {
			return false;
		}

		// Parse allowlist (one domain per line).
		$allowed_hosts = array_filter( array_map( 'trim', explode( "\n", $allowlist ) ) );

		// Check if host is in allowlist (exact match or subdomain).
		foreach ( $allowed_hosts as $allowed_host ) {
			if ( $host === $allowed_host ) {
				return true;
			}

			// Check if it's a subdomain (e.g., sub.example.com matches example.com).
			if ( str_ends_with( $host, '.' . $allowed_host ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Block the request with 403 error.
	 */
	private function block_request() {
		// Set 403 status.
		status_header( 403 );
		nocache_headers();

		// Output plain text message.
		header( 'Content-Type: text/plain; charset=utf-8' );
		echo esc_html__( 'Access denied: Hotlinking is not permitted.', 'wp-media-guard' );

		exit;
	}
}
