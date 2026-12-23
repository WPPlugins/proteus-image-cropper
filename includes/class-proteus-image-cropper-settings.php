<?php
/**
 * Presets and default output settings.
 *
 * @package ProteusImageCropper
 */

defined( 'ABSPATH' ) || exit;

/**
 * Stores and sanitises size presets and output defaults.
 */
class Proteus_Image_Cropper_Settings {

	const PRESETS_OPTION  = 'proteus_image_cropper_presets';
	const SETTINGS_OPTION = 'proteus_image_cropper_settings';

	const MIN_DIMENSION = 16;
	const MAX_DIMENSION = 6000;

	/**
	 * Presets shipped with the plugin.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public static function default_presets(): array {
		return array(
			array(
				'id'     => 'landscape-3-2',
				'label'  => __( 'Landscape 3:2', 'proteus-image-cropper' ),
				'width'  => 1440,
				'height' => 960,
			),
			array(
				'id'     => 'wide-16-9',
				'label'  => __( 'Wide 16:9', 'proteus-image-cropper' ),
				'width'  => 1920,
				'height' => 1080,
			),
			array(
				'id'     => 'square',
				'label'  => __( 'Square', 'proteus-image-cropper' ),
				'width'  => 1080,
				'height' => 1080,
			),
			array(
				'id'     => 'portrait-4-5',
				'label'  => __( 'Portrait 4:5', 'proteus-image-cropper' ),
				'width'  => 1080,
				'height' => 1350,
			),
			array(
				'id'     => 'social-share',
				'label'  => __( 'Social share (Open Graph)', 'proteus-image-cropper' ),
				'width'  => 1200,
				'height' => 630,
			),
		);
	}

	/**
	 * Saved presets, or the defaults when none are saved.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public static function get_presets(): array {
		$saved = get_option( self::PRESETS_OPTION, null );
		if ( ! is_array( $saved ) || empty( $saved ) ) {
			return self::default_presets();
		}
		return self::sanitize_presets( $saved );
	}

	/**
	 * Find one preset by id.
	 *
	 * @param string $id Preset id.
	 * @return array<string,mixed>|null
	 */
	public static function find_preset( string $id ): ?array {
		foreach ( self::get_presets() as $preset ) {
			if ( $preset['id'] === $id ) {
				return $preset;
			}
		}
		return null;
	}

	/**
	 * Clean a list of presets: valid sizes only, unique ids.
	 *
	 * @param array<int,mixed> $presets Raw presets.
	 * @return array<int,array<string,mixed>>
	 */
	public static function sanitize_presets( array $presets ): array {
		$clean = array();
		$ids   = array();

		foreach ( $presets as $preset ) {
			if ( ! is_array( $preset ) ) {
				continue;
			}
			$label  = isset( $preset['label'] ) ? sanitize_text_field( (string) $preset['label'] ) : '';
			$width  = isset( $preset['width'] ) ? absint( $preset['width'] ) : 0;
			$height = isset( $preset['height'] ) ? absint( $preset['height'] ) : 0;

			if ( '' === $label || ! self::valid_dimension( $width ) || ! self::valid_dimension( $height ) ) {
				continue;
			}

			$base = sanitize_title( $label );
			if ( '' === $base ) {
				$base = 'preset';
			}
			$id     = $base;
			$suffix = 2;
			while ( in_array( $id, $ids, true ) ) {
				$id = $base . '-' . $suffix;
				++$suffix;
			}
			$ids[] = $id;

			$clean[] = array(
				'id'     => $id,
				'label'  => $label,
				'width'  => $width,
				'height' => $height,
			);
		}

		return $clean;
	}

	/**
	 * Whether a dimension is inside the allowed range.
	 *
	 * @param int $value Pixels.
	 */
	public static function valid_dimension( int $value ): bool {
		return $value >= self::MIN_DIMENSION && $value <= self::MAX_DIMENSION;
	}

	/**
	 * Output defaults.
	 *
	 * @return array{format:string,quality:int,allow_upscale:bool}
	 */
	public static function get_settings(): array {
		$saved = get_option( self::SETTINGS_OPTION, array() );
		$saved = is_array( $saved ) ? $saved : array();

		return array(
			'format'        => ( isset( $saved['format'] ) && 'webp' === $saved['format'] ) ? 'webp' : 'jpeg',
			'quality'       => isset( $saved['quality'] ) ? self::clamp_quality( (int) $saved['quality'] ) : 85,
			'allow_upscale' => isset( $saved['allow_upscale'] ) ? (bool) $saved['allow_upscale'] : true,
		);
	}

	/**
	 * Keep quality between 40 and 100.
	 *
	 * @param int $quality Requested quality.
	 */
	public static function clamp_quality( int $quality ): int {
		return max( 40, min( 100, $quality ) );
	}
}
