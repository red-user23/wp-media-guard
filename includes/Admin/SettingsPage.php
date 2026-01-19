<?php
/**
 * Settings Page
 *
 * @package WPMediaGuard
 */

namespace WPMediaGuard\Admin;

/**
 * Handles plugin settings page.
 */
class SettingsPage {
	/**
	 * Settings page slug.
	 *
	 * @var string
	 */
	private $page_slug = 'wp-media-guard';

	/**
	 * Settings option group.
	 *
	 * @var string
	 */
	private $option_group = 'wpmg_settings';

	/**
	 * Constructor - register hooks.
	 */
	public function __construct() {
		add_action( 'admin_menu', [ $this, 'add_settings_page' ] );
		add_action( 'admin_init', [ $this, 'register_settings' ] );
	}

	/**
	 * Add settings page to WordPress admin.
	 */
	public function add_settings_page() {
		add_options_page(
			esc_html__( 'WP Media Guard Settings', 'wp-media-guard' ),
			esc_html__( 'WP Media Guard', 'wp-media-guard' ),
			'manage_options',
			$this->page_slug,
			[ $this, 'render_settings_page' ]
		);
	}

	/**
	 * Register plugin settings.
	 */
	public function register_settings() {
		// Hotlink Protection Section.
		add_settings_section(
			'wpmg_hotlink_section',
			esc_html__( 'Hotlink Protection', 'wp-media-guard' ),
			[ $this, 'render_hotlink_section' ],
			$this->page_slug
		);

		$this->register_setting( 'hotlink_protection_enabled', 'boolean' );
		$this->add_field(
			'hotlink_protection_enabled',
			__( 'Enable Hotlink Protection', 'wp-media-guard' ),
			'checkbox',
			'wpmg_hotlink_section'
		);

		$this->register_setting( 'hotlink_allowlist', 'textarea' );
		$this->add_field(
			'hotlink_allowlist',
			__( 'Allowed Domains', 'wp-media-guard' ),
			'textarea',
			'wpmg_hotlink_section',
			__( 'One domain per line (e.g., example.com). Current site is always allowed.', 'wp-media-guard' )
		);

		$this->register_setting( 'hotlink_allow_empty_referer', 'boolean' );
		$this->add_field(
			'hotlink_allow_empty_referer',
			__( 'Allow Empty Referer', 'wp-media-guard' ),
			'checkbox',
			'wpmg_hotlink_section',
			__( 'Allow requests without HTTP referer (recommended for compatibility).', 'wp-media-guard' )
		);

		// Watermark/Blur Section.
		add_settings_section(
			'wpmg_watermark_section',
			esc_html__( 'Watermark & Blur', 'wp-media-guard' ),
			[ $this, 'render_watermark_section' ],
			$this->page_slug
		);

		$this->register_setting( 'watermark_mode', 'string' );
		$this->add_field(
			'watermark_mode',
			__( 'Mode', 'wp-media-guard' ),
			'select',
			'wpmg_watermark_section',
			null,
			[
				'options' => [
					'off'       => __( 'Off', 'wp-media-guard' ),
					'watermark' => __( 'Watermark', 'wp-media-guard' ),
					'blur'      => __( 'Blur', 'wp-media-guard' ),
				],
			]
		);

		$this->register_setting( 'watermark_opacity', 'integer' );
		$this->add_field(
			'watermark_opacity',
			__( 'Watermark Opacity', 'wp-media-guard' ),
			'number',
			'wpmg_watermark_section',
			__( 'Value between 0-100 (default: 50).', 'wp-media-guard' ),
			[ 'min' => 0, 'max' => 100 ]
		);

		$this->register_setting( 'watermark_position', 'string' );
		$this->add_field(
			'watermark_position',
			__( 'Watermark Position', 'wp-media-guard' ),
			'select',
			'wpmg_watermark_section',
			null,
			[
				'options' => [
					'bottom-right' => __( 'Bottom Right', 'wp-media-guard' ),
					'bottom-left'  => __( 'Bottom Left', 'wp-media-guard' ),
					'top-right'    => __( 'Top Right', 'wp-media-guard' ),
					'top-left'     => __( 'Top Left', 'wp-media-guard' ),
					'center'       => __( 'Center', 'wp-media-guard' ),
				],
			]
		);

		$this->register_setting( 'blur_strength', 'integer' );
		$this->add_field(
			'blur_strength',
			__( 'Blur Strength', 'wp-media-guard' ),
			'number',
			'wpmg_watermark_section',
			__( 'Value between 1-10 (default: 5).', 'wp-media-guard' ),
			[ 'min' => 1, 'max' => 10 ]
		);

		$this->register_setting( 'watermark_custom_path', 'string' );
		$this->add_field(
			'watermark_custom_path',
			__( 'Custom Watermark Path', 'wp-media-guard' ),
			'text',
			'wpmg_watermark_section',
			__( 'Relative path in uploads directory (e.g., 2024/01/watermark.png). Leave empty to use default.', 'wp-media-guard' )
		);

		// Logging Section.
		add_settings_section(
			'wpmg_logging_section',
			esc_html__( 'Upload Logging & Review', 'wp-media-guard' ),
			[ $this, 'render_logging_section' ],
			$this->page_slug
		);

		$this->register_setting( 'logging_enabled', 'boolean' );
		$this->add_field(
			'logging_enabled',
			__( 'Enable Upload Logging', 'wp-media-guard' ),
			'checkbox',
			'wpmg_logging_section'
		);

		$this->register_setting( 'default_review_status', 'string' );
		$this->add_field(
			'default_review_status',
			__( 'Default Review Status for Images', 'wp-media-guard' ),
			'select',
			'wpmg_logging_section',
			null,
			[
				'options' => [
					'pending'  => __( 'Pending', 'wp-media-guard' ),
					'approved' => __( 'Approved', 'wp-media-guard' ),
				],
			]
		);
	}

	/**
	 * Register a setting.
	 *
	 * @param string $name Setting name (without prefix).
	 * @param string $type Setting type.
	 */
	private function register_setting( $name, $type ) {
		$option_name = 'wpmg_' . $name;

		register_setting(
			$this->option_group,
			$option_name,
			[
				'type'              => $type,
				'sanitize_callback' => [ $this, 'sanitize_setting' ],
			]
		);
	}

	/**
	 * Add a settings field.
	 *
	 * @param string $name Field name (without prefix).
	 * @param string $label Field label.
	 * @param string $type Field type.
	 * @param string $section Section ID.
	 * @param string $description Optional description.
	 * @param array  $args Additional arguments.
	 */
	private function add_field( $name, $label, $type, $section, $description = null, $args = [] ) {
		$option_name = 'wpmg_' . $name;

		add_settings_field(
			$option_name,
			$label,
			[ $this, 'render_field' ],
			$this->page_slug,
			$section,
			array_merge(
				[
					'name'        => $option_name,
					'type'        => $type,
					'description' => $description,
				],
				$args
			)
		);
	}

	/**
	 * Sanitize setting value.
	 *
	 * @param mixed $value Setting value.
	 * @return mixed Sanitized value.
	 */
	public function sanitize_setting( $value ) {
		// Handle different value types.
		if ( is_array( $value ) ) {
			return array_map( 'sanitize_text_field', $value );
		}

		return sanitize_text_field( $value );
	}

	/**
	 * Render hotlink section description.
	 */
	public function render_hotlink_section() {
		echo '<p>';
		echo esc_html__(
			'Configure hotlink protection to prevent other sites from directly linking to your images.',
			'wp-media-guard'
		);
		echo '</p>';
	}

	/**
	 * Render watermark section description.
	 */
	public function render_watermark_section() {
		echo '<p>';
		echo esc_html__(
			'Apply watermarks or blur effect to generated thumbnail images (not originals).',
			'wp-media-guard'
		);
		echo '</p>';
	}

	/**
	 * Render logging section description.
	 */
	public function render_logging_section() {
		echo '<p>';
		echo esc_html__(
			'Log media uploads and manage review workflow. View logs in Media → Media Guard.',
			'wp-media-guard'
		);
		echo '</p>';
	}

	/**
	 * Render a settings field.
	 *
	 * @param array $args Field arguments.
	 */
	public function render_field( $args ) {
		$name        = $args['name'];
		$type        = $args['type'];
		$description = $args['description'] ?? '';
		$value       = get_option( $name, $this->get_default_value( $name ) );

		switch ( $type ) {
			case 'checkbox':
				printf(
					'<input type="checkbox" name="%s" id="%s" value="1" %s />',
					esc_attr( $name ),
					esc_attr( $name ),
					checked( $value, true, false )
				);
				break;

			case 'text':
				printf(
					'<input type="text" name="%s" id="%s" value="%s" class="regular-text" />',
					esc_attr( $name ),
					esc_attr( $name ),
					esc_attr( $value )
				);
				break;

			case 'number':
				$min = $args['min'] ?? '';
				$max = $args['max'] ?? '';
				printf(
					'<input type="number" name="%s" id="%s" value="%s" min="%s" max="%s" class="small-text" />',
					esc_attr( $name ),
					esc_attr( $name ),
					esc_attr( $value ),
					esc_attr( $min ),
					esc_attr( $max )
				);
				break;

			case 'textarea':
				printf(
					'<textarea name="%s" id="%s" rows="5" class="large-text">%s</textarea>',
					esc_attr( $name ),
					esc_attr( $name ),
					esc_textarea( $value )
				);
				break;

			case 'select':
				$options = $args['options'] ?? [];
				printf( '<select name="%s" id="%s">', esc_attr( $name ), esc_attr( $name ) );
				foreach ( $options as $option_value => $option_label ) {
					printf(
						'<option value="%s" %s>%s</option>',
						esc_attr( $option_value ),
						selected( $value, $option_value, false ),
						esc_html( $option_label )
					);
				}
				echo '</select>';
				break;
		}

		if ( ! empty( $description ) ) {
			printf( '<p class="description">%s</p>', esc_html( $description ) );
		}
	}

	/**
	 * Get default value for a setting.
	 *
	 * @param string $name Option name.
	 * @return mixed Default value.
	 */
	private function get_default_value( $name ) {
		$defaults = [
			'wpmg_hotlink_protection_enabled' => true,
			'wpmg_hotlink_allowlist'          => wp_parse_url( home_url(), PHP_URL_HOST ),
			'wpmg_hotlink_allow_empty_referer' => true,
			'wpmg_watermark_mode'             => 'off',
			'wpmg_watermark_opacity'          => 50,
			'wpmg_watermark_position'         => 'bottom-right',
			'wpmg_blur_strength'              => 5,
			'wpmg_logging_enabled'            => true,
			'wpmg_default_review_status'      => 'pending',
			'wpmg_watermark_custom_path'      => '',
		];

		return $defaults[ $name ] ?? '';
	}

	/**
	 * Render settings page.
	 */
	public function render_settings_page() {
		// Check user capabilities.
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		?>
		<div class="wrap">
			<h1><?php echo esc_html( get_admin_page_title() ); ?></h1>

			<?php settings_errors(); ?>

			<form action="options.php" method="post">
				<?php
				settings_fields( $this->option_group );
				do_settings_sections( $this->page_slug );
				submit_button( __( 'Save Settings', 'wp-media-guard' ) );
				?>
			</form>

			<hr>

			<h2><?php esc_html_e( 'System Information', 'wp-media-guard' ); ?></h2>
			<table class="widefat striped">
				<tbody>
					<tr>
						<th style="width: 200px;"><?php esc_html_e( 'Plugin Version', 'wp-media-guard' ); ?></th>
						<td><?php echo esc_html( WPMG_VERSION ); ?></td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'WordPress Version', 'wp-media-guard' ); ?></th>
						<td><?php echo esc_html( get_bloginfo( 'version' ) ); ?></td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'PHP Version', 'wp-media-guard' ); ?></th>
						<td><?php echo esc_html( PHP_VERSION ); ?></td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'Imagick Extension', 'wp-media-guard' ); ?></th>
						<td>
							<?php
							if ( extension_loaded( 'imagick' ) ) {
								echo '<span style="color: green;">✓ ' . esc_html__( 'Installed', 'wp-media-guard' ) . '</span>';
							} else {
								echo '<span style="color: orange;">✗ ' . esc_html__( 'Not Installed', 'wp-media-guard' ) . '</span>';
							}
							?>
						</td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'GD Extension', 'wp-media-guard' ); ?></th>
						<td>
							<?php
							if ( extension_loaded( 'gd' ) ) {
								echo '<span style="color: green;">✓ ' . esc_html__( 'Installed', 'wp-media-guard' ) . '</span>';
							} else {
								echo '<span style="color: orange;">✗ ' . esc_html__( 'Not Installed', 'wp-media-guard' ) . '</span>';
							}
							?>
						</td>
					</tr>
				</tbody>
			</table>
		</div>
		<?php
	}
}
