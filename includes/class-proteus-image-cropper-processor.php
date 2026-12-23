<?php
/**
 * Crop, scale and save engine.
 *
 * The browser only chooses the crop. The original file is sent to the server,
 * which crops and scales it at full quality (Imagick when available, GD
 * otherwise) and adds the finished file to the Media Library. The original
 * upload stays in PHP's temporary folder and is discarded after the request.
 *
 * @package ProteusImageCropper
 */

defined( 'ABSPATH' ) || exit;

/**
 * Handles the save request and the image work.
 */
class Proteus_Image_Cropper_Processor {

	const AJAX_ACTION = 'proteus_image_cropper_save';
	const NONCE       = 'proteus_image_cropper_save';
	const META_KEY    = '_proteus_image_cropper';

	/** Largest source accepted, in pixels (80 megapixels). */
	const MAX_SOURCE_PIXELS = 80000000;

	/**
	 * Register hooks.
	 */
	public static function init(): void {
		add_action( 'wp_ajax_' . self::AJAX_ACTION, array( __CLASS__, 'ajax_save' ) );
	}

	/**
	 * Which engine this server will use.
	 *
	 * @return string 'imagick', 'gd' or ''.
	 */
	public static function engine(): string {
		$engine = '';
		if ( extension_loaded( 'imagick' ) && class_exists( 'Imagick' ) ) {
			$engine = 'imagick';
		} elseif ( extension_loaded( 'gd' ) && function_exists( 'imagecreatetruecolor' ) ) {
			$engine = 'gd';
		}

		/**
		 * Filters the image engine. Return 'gd' to force GD.
		 *
		 * @param string $engine 'imagick', 'gd' or ''.
		 */
		return (string) apply_filters( 'proteus_image_cropper_engine', $engine );
	}

	/**
	 * Whether the active engine can write WebP.
	 */
	public static function supports_webp(): bool {
		$engine = self::engine();
		if ( 'imagick' === $engine ) {
			return in_array( 'WEBP', Imagick::queryFormats( 'WEBP' ), true );
		}
		if ( 'gd' === $engine ) {
			return function_exists( 'imagewebp' );
		}
		return false;
	}

	/**
	 * AJAX: process one image and add it to the Media Library.
	 */
	public static function ajax_save(): void {
		check_ajax_referer( self::NONCE, 'nonce' );

		if ( ! current_user_can( 'upload_files' ) ) {
			self::fail( __( 'You do not have permission to upload files.', 'proteus-image-cropper' ), 403 );
		}

		$engine = self::engine();
		if ( '' === $engine ) {
			self::fail( __( 'This server has neither Imagick nor GD, so images cannot be processed.', 'proteus-image-cropper' ), 500 );
		}

		// Source file.
		if ( empty( $_FILES['source'] ) || ! is_array( $_FILES['source'] ) ) {
			self::fail( __( 'No image was received.', 'proteus-image-cropper' ) );
		}
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Each field is validated below.
		$file = $_FILES['source'];

		if ( ! isset( $file['error'] ) || UPLOAD_ERR_OK !== (int) $file['error'] ) {
			self::fail( self::upload_error_message( isset( $file['error'] ) ? (int) $file['error'] : UPLOAD_ERR_NO_FILE ) );
		}

		$tmp_path = isset( $file['tmp_name'] ) ? (string) $file['tmp_name'] : '';
		$name     = isset( $file['name'] ) ? sanitize_file_name( (string) $file['name'] ) : 'image';

		if ( '' === $tmp_path || ! is_uploaded_file( $tmp_path ) ) {
			self::fail( __( 'The upload could not be verified.', 'proteus-image-cropper' ) );
		}

		$allowed = array(
			'jpg|jpeg|jpe' => 'image/jpeg',
			'png'          => 'image/png',
			'webp'         => 'image/webp',
		);
		$check   = wp_check_filetype_and_ext( $tmp_path, $name, $allowed );
		$info    = wp_getimagesize( $tmp_path );

		if ( empty( $check['type'] ) || ! is_array( $info ) || ! in_array( $info['mime'], $allowed, true ) ) {
			self::fail( __( 'Please choose a JPEG, PNG or WebP image.', 'proteus-image-cropper' ) );
		}

		if ( (int) $info[0] * (int) $info[1] > self::MAX_SOURCE_PIXELS ) {
			self::fail( __( 'This image is larger than 80 megapixels. Please use a smaller version.', 'proteus-image-cropper' ) );
		}

		// Output size: a saved preset or a custom size.
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Nonce checked above.
		$preset_id = isset( $_POST['preset'] ) ? sanitize_key( wp_unslash( $_POST['preset'] ) ) : '';
		if ( 'custom' === $preset_id ) {
			$out_w = isset( $_POST['width'] ) ? absint( $_POST['width'] ) : 0;
			$out_h = isset( $_POST['height'] ) ? absint( $_POST['height'] ) : 0;
			$label = __( 'Custom', 'proteus-image-cropper' );
			if ( ! Proteus_Image_Cropper_Settings::valid_dimension( $out_w ) || ! Proteus_Image_Cropper_Settings::valid_dimension( $out_h ) ) {
				self::fail(
					sprintf(
						/* translators: 1: minimum pixels, 2: maximum pixels. */
						__( 'Custom sizes must be between %1$d and %2$d pixels.', 'proteus-image-cropper' ),
						Proteus_Image_Cropper_Settings::MIN_DIMENSION,
						Proteus_Image_Cropper_Settings::MAX_DIMENSION
					)
				);
			}
		} else {
			$preset = Proteus_Image_Cropper_Settings::find_preset( $preset_id );
			if ( null === $preset ) {
				self::fail( __( 'That size preset no longer exists. Reload the page and try again.', 'proteus-image-cropper' ) );
			}
			$out_w = (int) $preset['width'];
			$out_h = (int) $preset['height'];
			$label = (string) $preset['label'];
		}

		// Crop rectangle in the source image's upright pixels.
		$crop = array();
		foreach ( array( 'x', 'y', 'width', 'height' ) as $key ) {
			$field = 'crop_' . $key;
			$value = isset( $_POST[ $field ] ) ? sanitize_text_field( wp_unslash( $_POST[ $field ] ) ) : '';
			if ( ! is_numeric( $value ) ) {
				self::fail( __( 'The crop position was incomplete. Please try again.', 'proteus-image-cropper' ) );
			}
			$crop[ $key ] = (float) $value;
		}
		if ( $crop['width'] <= 0 || $crop['height'] <= 0 ) {
			self::fail( __( 'The crop position was invalid. Please try again.', 'proteus-image-cropper' ) );
		}

		$settings = Proteus_Image_Cropper_Settings::get_settings();
		$format   = ( isset( $_POST['format'] ) && 'webp' === sanitize_key( wp_unslash( $_POST['format'] ) ) ) ? 'webp' : 'jpeg';
		$quality  = isset( $_POST['quality'] ) ? Proteus_Image_Cropper_Settings::clamp_quality( absint( $_POST['quality'] ) ) : $settings['quality'];

		if ( 'webp' === $format && ! self::supports_webp() ) {
			self::fail( __( 'This server cannot create WebP files. Please choose JPEG.', 'proteus-image-cropper' ) );
		}

		$details = array(
			'filename' => isset( $_POST['filename'] ) ? sanitize_text_field( wp_unslash( $_POST['filename'] ) ) : '',
			'title'    => isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : '',
			'alt'      => isset( $_POST['alt'] ) ? sanitize_text_field( wp_unslash( $_POST['alt'] ) ) : '',
			'caption'  => isset( $_POST['caption'] ) ? sanitize_textarea_field( wp_unslash( $_POST['caption'] ) ) : '',
		);
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		$context = array(
			'source_name' => $name,
			'preset'      => $preset_id,
			'label'       => $label,
			'width'       => $out_w,
			'height'      => $out_h,
			'format'      => $format,
			'quality'     => $quality,
			'engine'      => $engine,
		);

		$result = self::process( $tmp_path, $crop, $context, $details, $settings['allow_upscale'] );

		if ( is_wp_error( $result ) ) {
			self::fail( $result->get_error_message() );
		}

		wp_send_json_success( $result );
	}

	/**
	 * Crop, scale, save and add to the Media Library.
	 *
	 * @param string               $source_path   Source file.
	 * @param array<string,float>  $crop          Crop in upright source pixels.
	 * @param array<string,mixed>  $context       Output size, format and engine.
	 * @param array<string,string> $details       Filename, title, alt, caption.
	 * @param bool                 $allow_upscale Whether small crops may be enlarged.
	 * @return array<string,mixed>|WP_Error
	 */
	public static function process( string $source_path, array $crop, array $context, array $details, bool $allow_upscale ) {
		wp_raise_memory_limit( 'image' );

		$ext      = 'webp' === $context['format'] ? 'webp' : 'jpg';
		$mime     = 'webp' === $context['format'] ? 'image/webp' : 'image/jpeg';
		$uploads  = wp_upload_dir();
		$filename = self::build_filename( $details['filename'], (string) $context['source_name'], (int) $context['width'], (int) $context['height'], $ext );

		if ( ! empty( $uploads['error'] ) ) {
			return new WP_Error( 'proteus_ic_uploads', $uploads['error'] );
		}

		$filename    = wp_unique_filename( $uploads['path'], $filename );
		$output_path = trailingslashit( $uploads['path'] ) . $filename;

		$written = 'imagick' === $context['engine']
			? self::write_with_imagick( $source_path, $output_path, $crop, $context, $allow_upscale )
			: self::write_with_gd( $source_path, $output_path, $crop, $context, $allow_upscale );

		if ( is_wp_error( $written ) ) {
			if ( file_exists( $output_path ) ) {
				wp_delete_file( $output_path );
			}
			return $written;
		}

		// Match the permissions WordPress gives normal uploads.
		$stat = stat( dirname( $output_path ) );
		if ( $stat ) {
			chmod( $output_path, $stat['mode'] & 0000666 ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_chmod
		}

		$title = '' !== $details['title'] ? $details['title'] : self::title_from_filename( $filename );

		$attachment_id = wp_insert_attachment(
			array(
				'post_mime_type' => $mime,
				'post_title'     => $title,
				'post_excerpt'   => $details['caption'],
				'post_content'   => '',
				'post_status'    => 'inherit',
			),
			$output_path,
			0,
			true
		);

		if ( is_wp_error( $attachment_id ) ) {
			wp_delete_file( $output_path );
			return $attachment_id;
		}

		require_once ABSPATH . 'wp-admin/includes/image.php';

		// The image is already the exact size the user chose, so stop WordPress
		// from making an extra "-scaled" copy of large outputs.
		add_filter( 'big_image_size_threshold', '__return_false', 999 );
		$metadata = wp_generate_attachment_metadata( $attachment_id, $output_path );
		remove_filter( 'big_image_size_threshold', '__return_false', 999 );

		wp_update_attachment_metadata( $attachment_id, $metadata );

		if ( '' !== $details['alt'] ) {
			update_post_meta( $attachment_id, '_wp_attachment_image_alt', $details['alt'] );
		}

		update_post_meta(
			$attachment_id,
			self::META_KEY,
			array(
				'source'  => (string) $context['source_name'],
				'preset'  => (string) $context['preset'],
				'size'    => $context['width'] . 'x' . $context['height'],
				'engine'  => (string) $context['engine'],
				'version' => PROTEUS_IC_VERSION,
			)
		);

		/**
		 * Fires after a cropped image is added to the Media Library.
		 *
		 * @param int                 $attachment_id New attachment.
		 * @param array<string,mixed> $context       Output details.
		 */
		do_action( 'proteus_image_cropper_saved', $attachment_id, $context );

		$thumb = wp_get_attachment_image_src( $attachment_id, 'medium' );

		return array(
			'attachmentId' => $attachment_id,
			'filename'     => $filename,
			'url'          => wp_get_attachment_url( $attachment_id ),
			'thumb'        => $thumb ? $thumb[0] : wp_get_attachment_url( $attachment_id ),
			'editUrl'      => get_edit_post_link( $attachment_id, 'raw' ),
			'width'        => (int) $context['width'],
			'height'       => (int) $context['height'],
			'label'        => (string) $context['label'],
			'filesize'     => size_format( (int) filesize( $output_path ), 1 ),
		);
	}

	/**
	 * Keep the crop inside the image and exactly at the output ratio.
	 *
	 * @param array<string,float> $crop     Requested crop.
	 * @param int                 $source_w Source width.
	 * @param int                 $source_h Source height.
	 * @param int                 $out_w    Output width.
	 * @param int                 $out_h    Output height.
	 * @return array{x:int,y:int,width:int,height:int}
	 */
	public static function normalise_crop( array $crop, int $source_w, int $source_h, int $out_w, int $out_h ): array {
		$ratio = $out_w / $out_h;

		$width  = min( (float) $crop['width'], (float) $source_w );
		$height = $width / $ratio;
		if ( $height > $source_h ) {
			$height = (float) $source_h;
			$width  = $height * $ratio;
		}

		$width  = max( 1, (int) round( $width ) );
		$height = max( 1, (int) round( $height ) );
		$x      = (int) round( max( 0, min( (float) $crop['x'], $source_w - $width ) ) );
		$y      = (int) round( max( 0, min( (float) $crop['y'], $source_h - $height ) ) );

		return array(
			'x'      => $x,
			'y'      => $y,
			'width'  => $width,
			'height' => $height,
		);
	}

	/**
	 * Imagick: best quality (Lanczos scaling, colour converted to sRGB).
	 *
	 * @param string              $source  Source path.
	 * @param string              $output  Output path.
	 * @param array<string,float> $crop    Crop.
	 * @param array<string,mixed> $context Output details.
	 * @param bool                $allow_upscale Allow enlarging.
	 * @return true|WP_Error
	 */
	private static function write_with_imagick( string $source, string $output, array $crop, array $context, bool $allow_upscale ) {
		$image = null;
		try {
			$image = new Imagick( $source );
			$image->setIteratorIndex( 0 );
			self::imagick_orient( $image );

			if ( Imagick::COLORSPACE_CMYK === $image->getImageColorspace() ) {
				$image->transformImageColorspace( Imagick::COLORSPACE_SRGB );
			}

			$box = self::normalise_crop( $crop, $image->getImageWidth(), $image->getImageHeight(), (int) $context['width'], (int) $context['height'] );

			if ( ! $allow_upscale && ( $box['width'] < $context['width'] || $box['height'] < $context['height'] ) ) {
				throw new RuntimeException( __( 'This crop is smaller than the output size. Zoom out or use a larger image.', 'proteus-image-cropper' ) );
			}

			$image->cropImage( $box['width'], $box['height'], $box['x'], $box['y'] );
			$image->setImagePage( 0, 0, 0, 0 );
			$image->resizeImage( (int) $context['width'], (int) $context['height'], Imagick::FILTER_LANCZOS, 1, false );

			if ( 'jpeg' === $context['format'] && $image->getImageAlphaChannel() ) {
				$image->setImageBackgroundColor( 'white' );
				$image->setImageAlphaChannel( Imagick::ALPHACHANNEL_REMOVE );
				$image->mergeImageLayers( Imagick::LAYERMETHOD_FLATTEN );
			}

			/**
			 * Lets add-ons adjust the image (for example, colour or sharpening)
			 * after cropping and scaling, before it is saved.
			 *
			 * @param Imagick             $image   Working image.
			 * @param array<string,mixed> $context Output details.
			 */
			do_action( 'proteus_image_cropper_imagick', $image, $context );

			$image->stripImage();
			$image->setImageFormat( 'webp' === $context['format'] ? 'webp' : 'jpeg' );
			$image->setImageCompressionQuality( (int) $context['quality'] );
			if ( 'jpeg' === $context['format'] ) {
				$image->setInterlaceScheme( Imagick::INTERLACE_PLANE );
			}

			if ( ! $image->writeImage( $output ) ) {
				throw new RuntimeException( __( 'The finished image could not be written.', 'proteus-image-cropper' ) );
			}
		} catch ( Throwable $e ) {
			return new WP_Error( 'proteus_ic_imagick', $e->getMessage() );
		} finally {
			if ( $image instanceof Imagick ) {
				$image->clear();
			}
		}
		return true;
	}

	/**
	 * Turn a camera photo upright using its orientation flag.
	 *
	 * @param Imagick $image Image.
	 */
	private static function imagick_orient( Imagick $image ): void {
		switch ( $image->getImageOrientation() ) {
			case Imagick::ORIENTATION_TOPRIGHT:
				$image->flopImage();
				break;
			case Imagick::ORIENTATION_BOTTOMRIGHT:
				$image->rotateImage( 'none', 180 );
				break;
			case Imagick::ORIENTATION_BOTTOMLEFT:
				$image->flipImage();
				break;
			case Imagick::ORIENTATION_LEFTTOP:
				$image->transposeImage();
				break;
			case Imagick::ORIENTATION_RIGHTTOP:
				$image->rotateImage( 'none', 90 );
				break;
			case Imagick::ORIENTATION_RIGHTBOTTOM:
				$image->transverseImage();
				break;
			case Imagick::ORIENTATION_LEFTBOTTOM:
				$image->rotateImage( 'none', 270 );
				break;
		}
		$image->setImageOrientation( Imagick::ORIENTATION_TOPLEFT );
	}

	/**
	 * GD: works on almost every host.
	 *
	 * @param string              $source  Source path.
	 * @param string              $output  Output path.
	 * @param array<string,float> $crop    Crop.
	 * @param array<string,mixed> $context Output details.
	 * @param bool                $allow_upscale Allow enlarging.
	 * @return true|WP_Error
	 */
	private static function write_with_gd( string $source, string $output, array $crop, array $context, bool $allow_upscale ) {
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local temporary file.
		$data = file_get_contents( $source );
		$src  = false !== $data ? imagecreatefromstring( $data ) : false;
		unset( $data );

		if ( ! $src ) {
			return new WP_Error( 'proteus_ic_gd', __( 'GD could not read this image.', 'proteus-image-cropper' ) );
		}

		$src = self::gd_orient( $src, $source );

		$box = self::normalise_crop( $crop, imagesx( $src ), imagesy( $src ), (int) $context['width'], (int) $context['height'] );

		if ( ! $allow_upscale && ( $box['width'] < $context['width'] || $box['height'] < $context['height'] ) ) {
			imagedestroy( $src );
			return new WP_Error( 'proteus_ic_small', __( 'This crop is smaller than the output size. Zoom out or use a larger image.', 'proteus-image-cropper' ) );
		}

		$dst = imagecreatetruecolor( (int) $context['width'], (int) $context['height'] );

		if ( 'jpeg' === $context['format'] ) {
			imagefill( $dst, 0, 0, imagecolorallocate( $dst, 255, 255, 255 ) );
		} else {
			imagealphablending( $dst, false );
			imagesavealpha( $dst, true );
			imagefill( $dst, 0, 0, imagecolorallocatealpha( $dst, 0, 0, 0, 127 ) );
		}

		imagecopyresampled( $dst, $src, 0, 0, $box['x'], $box['y'], (int) $context['width'], (int) $context['height'], $box['width'], $box['height'] );
		imagedestroy( $src );

		/**
		 * Lets add-ons adjust the image after cropping and scaling (GD engine).
		 *
		 * @param GdImage|resource    $dst     Working image.
		 * @param array<string,mixed> $context Output details.
		 */
		do_action( 'proteus_image_cropper_gd', $dst, $context );

		if ( 'webp' === $context['format'] ) {
			$ok = imagewebp( $dst, $output, (int) $context['quality'] );
		} else {
			imageinterlace( $dst, true );
			$ok = imagejpeg( $dst, $output, (int) $context['quality'] );
		}
		imagedestroy( $dst );

		if ( ! $ok ) {
			return new WP_Error( 'proteus_ic_gd_write', __( 'The finished image could not be written.', 'proteus-image-cropper' ) );
		}
		return true;
	}

	/**
	 * Turn a GD image upright using its EXIF orientation.
	 *
	 * @param GdImage|resource $image GD image.
	 * @param string           $path  Source path.
	 * @return GdImage|resource
	 */
	private static function gd_orient( $image, string $path ) {
		if ( ! function_exists( 'exif_read_data' ) ) {
			return $image;
		}
		$exif        = @exif_read_data( $path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- PNG/WebP have no EXIF block.
		$orientation = is_array( $exif ) && isset( $exif['Orientation'] ) ? (int) $exif['Orientation'] : 1;

		// Same steps as WordPress core (WP_Image_Editor::maybe_exif_rotate):
		// rotate anticlockwise first, then flip.
		$steps = array(
			2 => array( 0, IMG_FLIP_HORIZONTAL ),
			3 => array( 180, 0 ),
			4 => array( 0, IMG_FLIP_VERTICAL ),
			5 => array( 90, IMG_FLIP_VERTICAL ),
			6 => array( 270, 0 ),
			7 => array( 90, IMG_FLIP_HORIZONTAL ),
			8 => array( 90, 0 ),
		);
		if ( ! isset( $steps[ $orientation ] ) ) {
			return $image;
		}

		list( $angle, $flip ) = $steps[ $orientation ];
		if ( $angle ) {
			$rotated = imagerotate( $image, $angle, 0 );
			if ( $rotated ) {
				imagedestroy( $image );
				$image = $rotated;
			}
		}
		if ( $flip ) {
			imageflip( $image, $flip );
		}
		return $image;
	}

	/**
	 * Build a clean filename.
	 *
	 * @param string $requested Filename typed by the user (no extension needed).
	 * @param string $source    Original file name.
	 * @param int    $width     Output width.
	 * @param int    $height    Output height.
	 * @param string $ext       Extension.
	 */
	public static function build_filename( string $requested, string $source, int $width, int $height, string $ext ): string {
		$base = preg_replace( '/\.(jpe?g|png|webp|gif)$/i', '', $requested );
		$base = sanitize_title( (string) $base );

		if ( '' === $base ) {
			$base = sanitize_title( (string) preg_replace( '/\.[^.]+$/', '', $source ) );
			$base = ( '' === $base ? 'image' : $base ) . '-' . $width . 'x' . $height;
		}

		return $base . '.' . $ext;
	}

	/**
	 * Human title from a filename.
	 *
	 * @param string $filename Filename.
	 */
	private static function title_from_filename( string $filename ): string {
		$base = (string) preg_replace( '/\.[^.]+$/', '', $filename );
		return ucfirst( trim( str_replace( array( '-', '_' ), ' ', $base ) ) );
	}

	/**
	 * Plain-language upload errors.
	 *
	 * @param int $code PHP upload error.
	 */
	private static function upload_error_message( int $code ): string {
		switch ( $code ) {
			case UPLOAD_ERR_INI_SIZE:
			case UPLOAD_ERR_FORM_SIZE:
				return sprintf(
					/* translators: %s: maximum upload size. */
					__( 'This image is bigger than the server allows (%s). Use a smaller file or raise the upload limit.', 'proteus-image-cropper' ),
					size_format( wp_max_upload_size() )
				);
			case UPLOAD_ERR_PARTIAL:
				return __( 'The image only partly uploaded. Please try again.', 'proteus-image-cropper' );
			case UPLOAD_ERR_NO_FILE:
				return __( 'No image was received.', 'proteus-image-cropper' );
			default:
				return __( 'The server could not store the upload temporarily.', 'proteus-image-cropper' );
		}
	}

	/**
	 * Send an error response and stop.
	 *
	 * @param string $message Message.
	 * @param int    $status  HTTP status.
	 */
	private static function fail( string $message, int $status = 400 ): void {
		wp_send_json_error( array( 'message' => $message ), $status );
	}
}
