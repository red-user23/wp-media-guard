<?php
/**
 * Media Review Page
 *
 * @package WPMediaGuard
 */

namespace WPMediaGuard\Admin;

use WPMediaGuard\Services\UploadLogger;

/**
 * Handles media review queue admin page.
 */
class ReviewPage {
	/**
	 * Page slug.
	 *
	 * @var string
	 */
	private $page_slug = 'wp-media-guard-review';

	/**
	 * Constructor - register hooks.
	 */
	public function __construct() {
		add_action( 'admin_menu', [ $this, 'add_review_page' ] );
		add_action( 'admin_init', [ $this, 'handle_actions' ] );
	}

	/**
	 * Add review page to WordPress admin.
	 */
	public function add_review_page() {
		add_media_page(
			esc_html__( 'Media Guard Review', 'wp-media-guard' ),
			esc_html__( 'Media Guard', 'wp-media-guard' ),
			'upload_files',
			$this->page_slug,
			[ $this, 'render_review_page' ]
		);
	}

	/**
	 * Handle review actions.
	 */
	public function handle_actions() {
		// Check if we're on the upload page and have an action.
		if ( ! isset( $_GET['wpmg_action'] ) || ! isset( $_GET['attachment_id'] ) ) {
			return;
		}

		// Verify nonce.
		if ( ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( $_GET['_wpnonce'], 'wpmg_review_action' ) ) {
			return;
		}

		// Check user capability.
		if ( ! current_user_can( 'upload_files' ) ) {
			return;
		}

		$action = sanitize_text_field( $_GET['wpmg_action'] );
		$attachment_id = (int) $_GET['attachment_id'];

		// Handle single actions.
		$new_status = null;
		if ( $action === 'approve' ) {
			$new_status = 'approved';
		} elseif ( $action === 'reject' ) {
			$new_status = 'rejected';
		}

		if ( $new_status ) {
			UploadLogger::update_review_status( $attachment_id, $new_status );
			wp_safe_redirect( remove_query_arg( [ 'wpmg_action', 'attachment_id', '_wpnonce' ] ) );
			exit;
		}

		// Handle bulk actions.
		if ( isset( $_GET['action'] ) && isset( $_GET['media'] ) && is_array( $_GET['media'] ) ) {
			$bulk_action = sanitize_text_field( $_GET['action'] );
			$attachment_ids = array_map( 'intval', $_GET['media'] );

			if ( $bulk_action === 'bulk_approve' ) {
				foreach ( $attachment_ids as $id ) {
					UploadLogger::update_review_status( $id, 'approved' );
				}
			} elseif ( $bulk_action === 'bulk_reject' ) {
				foreach ( $attachment_ids as $id ) {
					UploadLogger::update_review_status( $id, 'rejected' );
				}
			}

			wp_safe_redirect( remove_query_arg( [ 'action', 'media', '_wpnonce' ] ) );
			exit;
		}
	}

	/**
	 * Render review page.
	 */
	public function render_review_page() {
		// Check user capabilities.
		if ( ! current_user_can( 'upload_files' ) ) {
			return;
		}

		// Get filter parameter.
		$filter_status = isset( $_GET['status'] ) ? sanitize_text_field( $_GET['status'] ) : 'all';

		// Query attachments.
		$attachments = $this->get_attachments( $filter_status );

		?>
		<div class="wrap">
			<h1 class="wp-heading-inline"><?php echo esc_html( get_admin_page_title() ); ?></h1>
			<hr class="wp-header-end">

			<?php $this->render_filters( $filter_status ); ?>

			<form method="get" action="">
				<input type="hidden" name="page" value="<?php echo esc_attr( $this->page_slug ); ?>" />
				<?php if ( $filter_status !== 'all' ) : ?>
					<input type="hidden" name="status" value="<?php echo esc_attr( $filter_status ); ?>" />
				<?php endif; ?>

				<?php $this->render_bulk_actions(); ?>

				<table class="wp-list-table widefat fixed striped">
					<thead>
						<tr>
							<td class="manage-column column-cb check-column">
								<input type="checkbox" id="cb-select-all" />
							</td>
							<th style="width: 60px;"><?php esc_html_e( 'Thumbnail', 'wp-media-guard' ); ?></th>
							<th><?php esc_html_e( 'File Name', 'wp-media-guard' ); ?></th>
							<th><?php esc_html_e( 'Type', 'wp-media-guard' ); ?></th>
							<th><?php esc_html_e( 'User', 'wp-media-guard' ); ?></th>
							<th><?php esc_html_e( 'Date', 'wp-media-guard' ); ?></th>
							<th><?php esc_html_e( 'Status', 'wp-media-guard' ); ?></th>
							<th><?php esc_html_e( 'Actions', 'wp-media-guard' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php if ( empty( $attachments ) ) : ?>
							<tr>
								<td colspan="8">
									<?php esc_html_e( 'No media files found.', 'wp-media-guard' ); ?>
								</td>
							</tr>
						<?php else : ?>
							<?php foreach ( $attachments as $attachment ) : ?>
								<?php $this->render_attachment_row( $attachment ); ?>
							<?php endforeach; ?>
						<?php endif; ?>
					</tbody>
				</table>

				<?php $this->render_bulk_actions(); ?>
			</form>
		</div>

		<style>
			.wpmg-status-badge {
				display: inline-block;
				padding: 4px 10px;
				font-size: 12px;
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
			.wpmg-filters {
				margin: 15px 0;
			}
			.wpmg-filters a {
				margin-right: 10px;
			}
		</style>

		<script>
			document.getElementById('cb-select-all')?.addEventListener('change', function() {
				const checkboxes = document.querySelectorAll('input[name="media[]"]');
				checkboxes.forEach(cb => cb.checked = this.checked);
			});
		</script>
		<?php
	}

	/**
	 * Get attachments based on filter.
	 *
	 * @param string $filter_status Status filter.
	 * @return array Attachments.
	 */
	private function get_attachments( $filter_status ) {
		$args = [
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'posts_per_page' => 100,
			'orderby'        => 'date',
			'order'          => 'DESC',
		];

		// Add meta query for status filter.
		if ( $filter_status !== 'all' ) {
			$args['meta_query'] = [
				[
					'key'     => '_wpmg_review_status',
					'value'   => $filter_status,
					'compare' => '=',
				],
			];
		} else {
			// For 'all', only show attachments that have a review status set.
			$args['meta_query'] = [
				[
					'key'     => '_wpmg_review_status',
					'compare' => 'EXISTS',
				],
			];
		}

		$query = new \WP_Query( $args );
		return $query->posts;
	}

	/**
	 * Render status filters.
	 *
	 * @param string $current_status Current filter status.
	 */
	private function render_filters( $current_status ) {
		$statuses = [
			'all'      => __( 'All', 'wp-media-guard' ),
			'pending'  => __( 'Pending', 'wp-media-guard' ),
			'approved' => __( 'Approved', 'wp-media-guard' ),
			'rejected' => __( 'Rejected', 'wp-media-guard' ),
		];

		echo '<div class="wpmg-filters">';

		foreach ( $statuses as $status => $label ) {
			$url = add_query_arg(
				[
					'page'   => $this->page_slug,
					'status' => $status,
				],
				admin_url( 'upload.php' )
			);

			if ( $status === 'all' ) {
				$url = remove_query_arg( 'status', $url );
			}

			$class = ( $current_status === $status ) ? 'current' : '';

			printf(
				'<a href="%s" class="%s">%s</a>',
				esc_url( $url ),
				esc_attr( $class ),
				esc_html( $label )
			);
		}

		echo '</div>';
	}

	/**
	 * Render bulk actions dropdown.
	 */
	private function render_bulk_actions() {
		?>
		<div class="tablenav top">
			<div class="alignleft actions bulkactions">
				<select name="action" id="bulk-action-selector-top">
					<option value="-1"><?php esc_html_e( 'Bulk Actions', 'wp-media-guard' ); ?></option>
					<option value="bulk_approve"><?php esc_html_e( 'Approve', 'wp-media-guard' ); ?></option>
					<option value="bulk_reject"><?php esc_html_e( 'Reject', 'wp-media-guard' ); ?></option>
				</select>
				<input type="submit" class="button action" value="<?php esc_attr_e( 'Apply', 'wp-media-guard' ); ?>" />
			</div>
		</div>
		<?php
	}

	/**
	 * Render attachment row.
	 *
	 * @param \WP_Post $attachment Attachment post object.
	 */
	private function render_attachment_row( $attachment ) {
		$attachment_id = $attachment->ID;
		$status = UploadLogger::get_review_status( $attachment_id );
		$log_data = UploadLogger::get_upload_log( $attachment_id );

		$thumbnail = wp_get_attachment_image( $attachment_id, [ 60, 60 ], true );
		$file_name = basename( get_attached_file( $attachment_id ) );
		$mime_type = get_post_mime_type( $attachment_id );
		$user_id = $log_data['user_id'] ?? $attachment->post_author;
		$user = get_userdata( $user_id );
		$user_name = $user ? $user->display_name : esc_html__( 'Unknown', 'wp-media-guard' );
		$date = get_the_date( '', $attachment );

		?>
		<tr>
			<th scope="row" class="check-column">
				<input type="checkbox" name="media[]" value="<?php echo esc_attr( $attachment_id ); ?>" />
			</th>
			<td><?php echo $thumbnail; ?></td>
			<td>
				<strong>
					<a href="<?php echo esc_url( get_edit_post_link( $attachment_id ) ); ?>">
						<?php echo esc_html( $file_name ); ?>
					</a>
				</strong>
			</td>
			<td><?php echo esc_html( $mime_type ); ?></td>
			<td><?php echo esc_html( $user_name ); ?></td>
			<td><?php echo esc_html( $date ); ?></td>
			<td>
				<span class="wpmg-status-badge wpmg-status-<?php echo esc_attr( $status ); ?>">
					<?php echo esc_html( ucfirst( $status ) ); ?>
				</span>
			</td>
			<td>
				<?php if ( $status !== 'approved' ) : ?>
					<a href="<?php echo esc_url( $this->get_action_url( $attachment_id, 'approve' ) ); ?>">
						<?php esc_html_e( 'Approve', 'wp-media-guard' ); ?>
					</a>
				<?php endif; ?>

				<?php if ( $status !== 'rejected' ) : ?>
					<?php if ( $status !== 'approved' ) : ?>
						|
					<?php endif; ?>
					<a href="<?php echo esc_url( $this->get_action_url( $attachment_id, 'reject' ) ); ?>">
						<?php esc_html_e( 'Reject', 'wp-media-guard' ); ?>
					</a>
				<?php endif; ?>
			</td>
		</tr>
		<?php
	}

	/**
	 * Get action URL.
	 *
	 * @param int    $attachment_id Attachment ID.
	 * @param string $action Action.
	 * @return string Action URL.
	 */
	private function get_action_url( $attachment_id, $action ) {
		return wp_nonce_url(
			add_query_arg(
				[
					'page'          => $this->page_slug,
					'wpmg_action'   => $action,
					'attachment_id' => $attachment_id,
				],
				admin_url( 'upload.php' )
			),
			'wpmg_review_action'
		);
	}
}
