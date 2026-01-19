<?php
/**
 * Upload Logger Service
 *
 * @package WPMediaGuard
 */

namespace WPMediaGuard\Services;

/**
 * Handles logging of media uploads and review status.
 */
class UploadLogger {
	/**
	 * Constructor - register hooks.
	 */
	public function __construct() {
		add_action( 'add_attachment', [ $this, 'log_upload' ] );
		add_filter( 'manage_media_columns', [ $this, 'add_review_column' ] );
		add_action( 'manage_media_custom_column', [ $this, 'display_review_column' ], 10, 2 );
	}

	/**
	 * Log media upload.
	 *
	 * @param int $attachment_id Attachment ID.
	 */
	public function log_upload( $attachment_id ) {
		// Check if logging is enabled.
		if ( ! get_option( 'wpmg_logging_enabled', true ) ) {
			return;
		}

		// Get attachment details.
		$attachment = get_post( $attachment_id );
		if ( ! $attachment ) {
			return;
		}

		// Get current user.
		$user_id = get_current_user_id();

		// Determine default review status.
		$mime_type = get_post_mime_type( $attachment_id );
		$is_image = strpos( $mime_type, 'image/' ) === 0;

		if ( $is_image ) {
			$review_status = get_option( 'wpmg_default_review_status', 'pending' );
		} else {
			$review_status = 'approved';
		}

		// Store log data as post meta.
		$log_data = [
			'user_id'    => $user_id,
			'timestamp'  => current_time( 'mysql' ),
			'file_name'  => basename( get_attached_file( $attachment_id ) ),
			'mime_type'  => $mime_type,
		];

		update_post_meta( $attachment_id, '_wpmg_upload_log', $log_data );
		update_post_meta( $attachment_id, '_wpmg_review_status', $review_status );
	}

	/**
	 * Add review status column to media library.
	 *
	 * @param array $columns Existing columns.
	 * @return array Modified columns.
	 */
	public function add_review_column( $columns ) {
		$columns['wpmg_review'] = esc_html__( 'Review Status', 'wp-media-guard' );
		return $columns;
	}

	/**
	 * Display review status in media library column.
	 *
	 * @param string $column_name Column name.
	 * @param int    $attachment_id Attachment ID.
	 */
	public function display_review_column( $column_name, $attachment_id ) {
		if ( $column_name !== 'wpmg_review' ) {
			return;
		}

		$status = get_post_meta( $attachment_id, '_wpmg_review_status', true );

		if ( empty( $status ) ) {
			$status = 'approved';
		}

		// Display status badge.
		$badge_class = $this->get_status_badge_class( $status );
		echo '<span class="wpmg-status-badge ' . esc_attr( $badge_class ) . '">';
		echo esc_html( ucfirst( $status ) );
		echo '</span>';

		// Add quick action links if user has capability.
		if ( current_user_can( 'upload_files' ) ) {
			echo '<div class="row-actions">';

			if ( $status !== 'approved' ) {
				$approve_url = $this->get_action_url( $attachment_id, 'approve' );
				echo '<span class="approve">';
				echo '<a href="' . esc_url( $approve_url ) . '">' . esc_html__( 'Approve', 'wp-media-guard' ) . '</a>';
				echo '</span>';
			}

			if ( $status !== 'rejected' ) {
				if ( $status !== 'approved' ) {
					echo ' | ';
				}
				$reject_url = $this->get_action_url( $attachment_id, 'reject' );
				echo '<span class="reject">';
				echo '<a href="' . esc_url( $reject_url ) . '">' . esc_html__( 'Reject', 'wp-media-guard' ) . '</a>';
				echo '</span>';
			}

			echo '</div>';
		}

		// Add inline CSS for status badges.
		static $css_added = false;
		if ( ! $css_added ) {
			$this->add_inline_css();
			$css_added = true;
		}
	}

	/**
	 * Get status badge CSS class.
	 *
	 * @param string $status Review status.
	 * @return string CSS class.
	 */
	private function get_status_badge_class( $status ) {
		$classes = [
			'pending'  => 'wpmg-status-pending',
			'approved' => 'wpmg-status-approved',
			'rejected' => 'wpmg-status-rejected',
		];

		return $classes[ $status ] ?? 'wpmg-status-pending';
	}

	/**
	 * Get action URL for review actions.
	 *
	 * @param int    $attachment_id Attachment ID.
	 * @param string $action Action (approve/reject).
	 * @return string Action URL.
	 */
	private function get_action_url( $attachment_id, $action ) {
		return wp_nonce_url(
			add_query_arg(
				[
					'wpmg_action' => $action,
					'attachment_id' => $attachment_id,
				],
				admin_url( 'upload.php' )
			),
			'wpmg_review_action'
		);
	}

	/**
	 * Add inline CSS for status badges.
	 */
	private function add_inline_css() {
		?>
		<style type="text/css">
			.wpmg-status-badge {
				display: inline-block;
				padding: 2px 8px;
				font-size: 11px;
				font-weight: 600;
				border-radius: 3px;
				text-transform: uppercase;
			}
			.wpmg-status-pending {
				background-color: #f0ad4e;
				color: #fff;
			}
			.wpmg-status-approved {
				background-color: #5cb85c;
				color: #fff;
			}
			.wpmg-status-rejected {
				background-color: #d9534f;
				color: #fff;
			}
		</style>
		<?php
	}

	/**
	 * Update review status for an attachment.
	 *
	 * @param int    $attachment_id Attachment ID.
	 * @param string $status New status.
	 * @return bool Success status.
	 */
	public static function update_review_status( $attachment_id, $status ) {
		$allowed_statuses = [ 'pending', 'approved', 'rejected' ];

		if ( ! in_array( $status, $allowed_statuses, true ) ) {
			return false;
		}

		return update_post_meta( $attachment_id, '_wpmg_review_status', $status );
	}

	/**
	 * Get upload log data for an attachment.
	 *
	 * @param int $attachment_id Attachment ID.
	 * @return array|false Log data or false.
	 */
	public static function get_upload_log( $attachment_id ) {
		return get_post_meta( $attachment_id, '_wpmg_upload_log', true );
	}

	/**
	 * Get review status for an attachment.
	 *
	 * @param int $attachment_id Attachment ID.
	 * @return string Review status.
	 */
	public static function get_review_status( $attachment_id ) {
		$status = get_post_meta( $attachment_id, '_wpmg_review_status', true );
		return ! empty( $status ) ? $status : 'approved';
	}
}
