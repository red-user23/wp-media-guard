<?php
/**
 * Watermark and Blur Service
 *
 * @package WPMediaGuard
 */

namespace WPMediaGuard\Services;

/**
 * Handles watermarking and blurring of generated thumbnail images.
 */
class WatermarkService {
	/**
	 * Image processing library ('imagick', 'gd', or 'none').
	 *
	 * @var string
	 */
	private $library = 'none';

	/**
	 * Constructor - register hooks and detect library.
	 */
	public function __construct() {
		$this->detect_library();
		add_filter( 'wp_generate_attachment_metadata', [ $this, 'process_attachment_metadata' ], 10, 2 );
		add_action( 'admin_notices', [ $this, 'show_library_notice' ] );
	}

	/**
	 * Detect available image processing library.
	 */
	private function detect_library() {
		if ( extension_loaded( 'imagick' ) && class_exists( 'Imagick' ) ) {
			$this->library = 'imagick';
		} elseif ( extension_loaded( 'gd' ) && function_exists( 'gd_info' ) ) {
			$this->library = 'gd';
		}
	}

	/**
	 * Show admin notice if no image library is available.
	 */
	public function show_library_notice() {
		$mode = get_option( 'wpmg_watermark_mode', 'off' );

		if ( $mode !== 'off' && $this->library === 'none' ) {
			?>
			<div class="notice notice-warning">
				<p>
					<?php
					echo esc_html__(
						'WP Media Guard: Watermark/blur feature requires Imagick or GD extension. Please enable one of these PHP extensions.',
						'wp-media-guard'
					);
					?>
				</p>
			</div>
			<?php
		}
	}

	/**
	 * Process attachment metadata to add watermark or blur.
	 *
	 * @param array $metadata Attachment metadata.
	 * @param int   $attachment_id Attachment ID.
	 * @return array Modified metadata.
	 */
	public function process_attachment_metadata( $metadata, $attachment_id ) {
		// Check if processing is enabled.
		$mode = get_option( 'wpmg_watermark_mode', 'off' );

		if ( $mode === 'off' || $this->library === 'none' ) {
			return $metadata;
		}

		// Only process images.
		if ( ! isset( $metadata['sizes'] ) || ! is_array( $metadata['sizes'] ) ) {
			return $metadata;
		}

		// Get upload directory.
		$upload_dir = wp_upload_dir();
		$base_dir   = $upload_dir['basedir'];

		// Get the directory where the original file is stored.
		$file_path = get_attached_file( $attachment_id );
		$file_dir  = dirname( $file_path );

		// Process each generated size (thumbnails only, not original).
		foreach ( $metadata['sizes'] as $size_name => $size_data ) {
			$size_file = $file_dir . '/' . $size_data['file'];

			if ( ! file_exists( $size_file ) ) {
				continue;
			}

			// Apply watermark or blur based on mode.
			if ( $mode === 'watermark' ) {
				$this->apply_watermark( $size_file );
			} elseif ( $mode === 'blur' ) {
				$this->apply_blur( $size_file );
			}
		}

		return $metadata;
	}

	/**
	 * Apply watermark to an image file.
	 *
	 * @param string $image_path Path to image file.
	 * @return bool Success status.
	 */
	private function apply_watermark( $image_path ) {
		// Get watermark settings.
		$opacity  = (int) get_option( 'wpmg_watermark_opacity', 50 );
		$position = get_option( 'wpmg_watermark_position', 'bottom-right' );

		// Get watermark file path.
		$watermark_path = $this->get_watermark_path();

		if ( ! $watermark_path || ! file_exists( $watermark_path ) ) {
			return false;
		}

		// Apply watermark using available library.
		if ( $this->library === 'imagick' ) {
			return $this->apply_watermark_imagick( $image_path, $watermark_path, $opacity, $position );
		} elseif ( $this->library === 'gd' ) {
			return $this->apply_watermark_gd( $image_path, $watermark_path, $opacity, $position );
		}

		return false;
	}

	/**
	 * Apply watermark using Imagick.
	 *
	 * @param string $image_path Path to image file.
	 * @param string $watermark_path Path to watermark file.
	 * @param int    $opacity Opacity (0-100).
	 * @param string $position Position.
	 * @return bool Success status.
	 */
	private function apply_watermark_imagick( $image_path, $watermark_path, $opacity, $position ) {
		try {
			$image     = new \Imagick( $image_path );
			$watermark = new \Imagick( $watermark_path );

			// Scale watermark to 20% of image width.
			$image_width = $image->getImageWidth();
			$image_height = $image->getImageHeight();
			$watermark_width = $watermark->getImageWidth();
			$watermark_height = $watermark->getImageHeight();

			$new_width = (int) ( $image_width * 0.2 );
			$scale_factor = $new_width / $watermark_width;
			$new_height = (int) ( $watermark_height * $scale_factor );

			$watermark->scaleImage( $new_width, $new_height );

			// Set opacity.
			$watermark->setImageOpacity( $opacity / 100 );

			// Calculate position.
			list( $x, $y ) = $this->calculate_position( $image_width, $image_height, $new_width, $new_height, $position );

			// Composite watermark onto image.
			$image->compositeImage( $watermark, \Imagick::COMPOSITE_OVER, $x, $y );

			// Save image.
			$image->writeImage( $image_path );

			// Clean up.
			$image->clear();
			$watermark->clear();

			return true;
		} catch ( \Exception $e ) {
			// Fail gracefully.
			return false;
		}
	}

	/**
	 * Apply watermark using GD.
	 *
	 * @param string $image_path Path to image file.
	 * @param string $watermark_path Path to watermark file.
	 * @param int    $opacity Opacity (0-100).
	 * @param string $position Position.
	 * @return bool Success status.
	 */
	private function apply_watermark_gd( $image_path, $watermark_path, $opacity, $position ) {
		// Get image type.
		$image_info = getimagesize( $image_path );
		if ( ! $image_info ) {
			return false;
		}

		// Create image resource from file.
		$image = $this->create_gd_image_from_file( $image_path, $image_info[2] );
		if ( ! $image ) {
			return false;
		}

		// Load watermark (must be PNG).
		$watermark = imagecreatefrompng( $watermark_path );
		if ( ! $watermark ) {
			imagedestroy( $image );
			return false;
		}

		// Get dimensions.
		$image_width = imagesx( $image );
		$image_height = imagesy( $image );
		$watermark_width = imagesx( $watermark );
		$watermark_height = imagesy( $watermark );

		// Scale watermark to 20% of image width.
		$new_width = (int) ( $image_width * 0.2 );
		$scale_factor = $new_width / $watermark_width;
		$new_height = (int) ( $watermark_height * $scale_factor );

		$watermark_resized = imagecreatetruecolor( $new_width, $new_height );
		imagealphablending( $watermark_resized, false );
		imagesavealpha( $watermark_resized, true );

		imagecopyresampled(
			$watermark_resized,
			$watermark,
			0,
			0,
			0,
			0,
			$new_width,
			$new_height,
			$watermark_width,
			$watermark_height
		);

		// Calculate position.
		list( $x, $y ) = $this->calculate_position( $image_width, $image_height, $new_width, $new_height, $position );

		// Apply watermark with opacity.
		imagecopymerge( $image, $watermark_resized, $x, $y, 0, 0, $new_width, $new_height, $opacity );

		// Save image.
		$result = $this->save_gd_image( $image, $image_path, $image_info[2] );

		// Clean up.
		imagedestroy( $image );
		imagedestroy( $watermark );
		imagedestroy( $watermark_resized );

		return $result;
	}

	/**
	 * Apply blur to an image file.
	 *
	 * @param string $image_path Path to image file.
	 * @return bool Success status.
	 */
	private function apply_blur( $image_path ) {
		$strength = (int) get_option( 'wpmg_blur_strength', 5 );

		if ( $this->library === 'imagick' ) {
			return $this->apply_blur_imagick( $image_path, $strength );
		} elseif ( $this->library === 'gd' ) {
			return $this->apply_blur_gd( $image_path, $strength );
		}

		return false;
	}

	/**
	 * Apply blur using Imagick.
	 *
	 * @param string $image_path Path to image file.
	 * @param int    $strength Blur strength (1-10).
	 * @return bool Success status.
	 */
	private function apply_blur_imagick( $image_path, $strength ) {
		try {
			$image = new \Imagick( $image_path );

			// Apply gaussian blur (sigma = strength, radius = 0 for auto).
			$image->gaussianBlurImage( 0, $strength );

			// Save image.
			$image->writeImage( $image_path );

			// Clean up.
			$image->clear();

			return true;
		} catch ( \Exception $e ) {
			return false;
		}
	}

	/**
	 * Apply blur using GD.
	 *
	 * @param string $image_path Path to image file.
	 * @param int    $strength Blur strength (1-10).
	 * @return bool Success status.
	 */
	private function apply_blur_gd( $image_path, $strength ) {
		$image_info = getimagesize( $image_path );
		if ( ! $image_info ) {
			return false;
		}

		$image = $this->create_gd_image_from_file( $image_path, $image_info[2] );
		if ( ! $image ) {
			return false;
		}

		// Apply gaussian blur filter multiple times for stronger effect.
		for ( $i = 0; $i < $strength; $i++ ) {
			imagefilter( $image, IMG_FILTER_GAUSSIAN_BLUR );
		}

		// Save image.
		$result = $this->save_gd_image( $image, $image_path, $image_info[2] );

		// Clean up.
		imagedestroy( $image );

		return $result;
	}

	/**
	 * Get watermark file path.
	 *
	 * @return string|false Watermark path or false.
	 */
	private function get_watermark_path() {
		// Check if custom watermark is set.
		$custom_watermark = get_option( 'wpmg_watermark_custom_path', '' );

		if ( ! empty( $custom_watermark ) ) {
			$upload_dir = wp_upload_dir();
			$full_path = $upload_dir['basedir'] . '/' . ltrim( $custom_watermark, '/' );

			if ( file_exists( $full_path ) ) {
				return $full_path;
			}
		}

		// Use default watermark.
		$default_path = WPMG_PLUGIN_DIR . 'assets/default-watermark.png';

		if ( file_exists( $default_path ) ) {
			return $default_path;
		}

		return false;
	}

	/**
	 * Calculate watermark position coordinates.
	 *
	 * @param int    $image_width Image width.
	 * @param int    $image_height Image height.
	 * @param int    $watermark_width Watermark width.
	 * @param int    $watermark_height Watermark height.
	 * @param string $position Position setting.
	 * @return array [x, y] coordinates.
	 */
	private function calculate_position( $image_width, $image_height, $watermark_width, $watermark_height, $position ) {
		$margin = 10; // 10px margin from edges.

		switch ( $position ) {
			case 'top-left':
				return [ $margin, $margin ];

			case 'top-right':
				return [ $image_width - $watermark_width - $margin, $margin ];

			case 'bottom-left':
				return [ $margin, $image_height - $watermark_height - $margin ];

			case 'center':
				return [
					(int) ( ( $image_width - $watermark_width ) / 2 ),
					(int) ( ( $image_height - $watermark_height ) / 2 ),
				];

			case 'bottom-right':
			default:
				return [
					$image_width - $watermark_width - $margin,
					$image_height - $watermark_height - $margin,
				];
		}
	}

	/**
	 * Create GD image resource from file.
	 *
	 * @param string $file_path File path.
	 * @param int    $image_type Image type constant.
	 * @return resource|false GD image resource or false.
	 */
	private function create_gd_image_from_file( $file_path, $image_type ) {
		switch ( $image_type ) {
			case IMAGETYPE_JPEG:
				return imagecreatefromjpeg( $file_path );
			case IMAGETYPE_PNG:
				return imagecreatefrompng( $file_path );
			case IMAGETYPE_GIF:
				return imagecreatefromgif( $file_path );
			case IMAGETYPE_WEBP:
				if ( function_exists( 'imagecreatefromwebp' ) ) {
					return imagecreatefromwebp( $file_path );
				}
				return false;
			default:
				return false;
		}
	}

	/**
	 * Save GD image resource to file.
	 *
	 * @param resource $image GD image resource.
	 * @param string   $file_path File path.
	 * @param int      $image_type Image type constant.
	 * @return bool Success status.
	 */
	private function save_gd_image( $image, $file_path, $image_type ) {
		switch ( $image_type ) {
			case IMAGETYPE_JPEG:
				return imagejpeg( $image, $file_path, 90 );
			case IMAGETYPE_PNG:
				return imagepng( $image, $file_path );
			case IMAGETYPE_GIF:
				return imagegif( $image, $file_path );
			case IMAGETYPE_WEBP:
				if ( function_exists( 'imagewebp' ) ) {
					return imagewebp( $image, $file_path, 90 );
				}
				return false;
			default:
				return false;
		}
	}
}
