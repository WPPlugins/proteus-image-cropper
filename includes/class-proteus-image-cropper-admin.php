<?php
/**
 * Admin screen: Media > Cropper[Next].
 *
 * @package ProteusImageCropper
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registers and renders the cropper screen and its settings form.
 */
class Proteus_Image_Cropper_Admin {

	const SETTINGS_ACTION = 'proteus_image_cropper_save_settings';

	/**
	 * Page hook suffix.
	 *
	 * @var string
	 */
	private static $hook = '';

	/**
	 * Register hooks.
	 */
	public static function init(): void {
		add_action( 'admin_menu', array( __CLASS__, 'register_page' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_action( 'admin_post_' . self::SETTINGS_ACTION, array( __CLASS__, 'save_settings' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( PROTEUS_IC_FILE ), array( __CLASS__, 'action_links' ) );
	}

	/**
	 * Admin page URL.
	 */
	public static function page_url(): string {
		return admin_url( 'upload.php?page=' . PROTEUS_IC_SLUG );
	}

	/**
	 * Add Media > Cropper[Next].
	 */
	public static function register_page(): void {
		self::$hook = (string) add_media_page(
			__( 'Proteus Image Cropper', 'proteus-image-cropper' ),
			__( 'Cropper[Next]', 'proteus-image-cropper' ),
			'upload_files',
			PROTEUS_IC_SLUG,
			array( __CLASS__, 'render_page' )
		);
	}

	/**
	 * "Open Cropper[Next]" link on the Plugins screen.
	 *
	 * @param array<int|string,string> $links Links.
	 * @return array<int|string,string>
	 */
	public static function action_links( array $links ): array {
		array_unshift(
			$links,
			sprintf( '<a href="%s">%s</a>', esc_url( self::page_url() ), esc_html__( 'Open Cropper[Next]', 'proteus-image-cropper' ) )
		);
		return $links;
	}

	/**
	 * Scripts and styles, on this screen only.
	 *
	 * @param string $hook_suffix Current screen.
	 */
	public static function enqueue( string $hook_suffix ): void {
		if ( '' === self::$hook || $hook_suffix !== self::$hook ) {
			return;
		}

		wp_enqueue_style( 'proteus-image-cropper', PROTEUS_IC_URL . 'assets/css/admin.css', array(), PROTEUS_IC_VERSION );
		wp_enqueue_script( 'proteus-image-cropper', PROTEUS_IC_URL . 'assets/js/admin.js', array(), PROTEUS_IC_VERSION, true );

		$settings = Proteus_Image_Cropper_Settings::get_settings();

		$data = array(
			'ajaxUrl'      => admin_url( 'admin-ajax.php' ),
			'action'       => Proteus_Image_Cropper_Processor::AJAX_ACTION,
			'nonce'        => wp_create_nonce( Proteus_Image_Cropper_Processor::NONCE ),
			'presets'      => Proteus_Image_Cropper_Settings::get_presets(),
			'allowUpscale' => $settings['allow_upscale'],
			'maxUpload'    => wp_max_upload_size(),
			'minSize'      => Proteus_Image_Cropper_Settings::MIN_DIMENSION,
			'maxSize'      => Proteus_Image_Cropper_Settings::MAX_DIMENSION,
			'i18n'         => array(
				'chooseImage'   => __( 'Choose an image to start.', 'proteus-image-cropper' ),
				'wrongType'     => __( 'Please choose a JPEG, PNG or WebP image. (iPhone HEIC photos need converting to JPEG first.)', 'proteus-image-cropper' ),
				/* translators: %s: maximum upload size. */
				'tooBig'        => __( 'This file is bigger than the server upload limit of %s.', 'proteus-image-cropper' ),
				'loadError'     => __( 'This image could not be opened in the browser.', 'proteus-image-cropper' ),
				/* translators: 1: crop width, 2: crop height. */
				'sourceCrop'    => __( 'Crop uses %1$s × %2$s pixels of the original.', 'proteus-image-cropper' ),
				'cropGood'      => __( 'Good: no enlarging needed.', 'proteus-image-cropper' ),
				'cropUpscale'   => __( 'This crop is smaller than the output, so it will be enlarged and may look soft.', 'proteus-image-cropper' ),
				'cropBlocked'   => __( 'This crop is smaller than the output. Zoom out or use a larger image.', 'proteus-image-cropper' ),
				/* translators: 1: minimum pixels, 2: maximum pixels. */
				'customInvalid' => __( 'Enter a width and height between %1$s and %2$s pixels.', 'proteus-image-cropper' ),
				/* translators: %s: upload percentage. */
				'uploading'     => __( 'Uploading… %s%%', 'proteus-image-cropper' ),
				'processing'    => __( 'Cropping and saving…', 'proteus-image-cropper' ),
				'saved'         => __( 'Saved to the Media Library. You can save another size from the same image.', 'proteus-image-cropper' ),
				'failed'        => __( 'The image could not be saved.', 'proteus-image-cropper' ),
				'edit'          => __( 'Edit in Media Library', 'proteus-image-cropper' ),
				'view'          => __( 'View file', 'proteus-image-cropper' ),
				'copy'          => __( 'Copy URL', 'proteus-image-cropper' ),
				'copied'        => __( 'Copied', 'proteus-image-cropper' ),
			),
		);

		// JSON keeps true/false and numbers intact (wp_localize_script turns them into strings).
		wp_add_inline_script( 'proteus-image-cropper', 'window.ProteusImageCropper = ' . wp_json_encode( $data ) . ';', 'before' );
	}

	/**
	 * Save presets and output defaults.
	 */
	public static function save_settings(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to change these settings.', 'proteus-image-cropper' ), 403 );
		}
		check_admin_referer( self::SETTINGS_ACTION );

		// phpcs:disable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitised per field below.
		$labels  = isset( $_POST['preset_label'] ) && is_array( $_POST['preset_label'] ) ? wp_unslash( $_POST['preset_label'] ) : array();
		$widths  = isset( $_POST['preset_width'] ) && is_array( $_POST['preset_width'] ) ? wp_unslash( $_POST['preset_width'] ) : array();
		$heights = isset( $_POST['preset_height'] ) && is_array( $_POST['preset_height'] ) ? wp_unslash( $_POST['preset_height'] ) : array();
		// phpcs:enable

		$presets = array();
		foreach ( $labels as $i => $label ) {
			$presets[] = array(
				'label'  => sanitize_text_field( (string) $label ),
				'width'  => isset( $widths[ $i ] ) ? absint( $widths[ $i ] ) : 0,
				'height' => isset( $heights[ $i ] ) ? absint( $heights[ $i ] ) : 0,
			);
		}
		$presets = Proteus_Image_Cropper_Settings::sanitize_presets( $presets );

		if ( isset( $_POST['restore_defaults'] ) ) {
			delete_option( Proteus_Image_Cropper_Settings::PRESETS_OPTION );
		} else {
			update_option( Proteus_Image_Cropper_Settings::PRESETS_OPTION, $presets, false );
		}

		update_option(
			Proteus_Image_Cropper_Settings::SETTINGS_OPTION,
			array(
				'format'        => ( isset( $_POST['default_format'] ) && 'webp' === sanitize_key( wp_unslash( $_POST['default_format'] ) ) ) ? 'webp' : 'jpeg',
				'quality'       => isset( $_POST['default_quality'] ) ? Proteus_Image_Cropper_Settings::clamp_quality( absint( $_POST['default_quality'] ) ) : 85,
				'allow_upscale' => ! empty( $_POST['allow_upscale'] ),
			),
			false
		);

		wp_safe_redirect(
			add_query_arg(
				array(
					'tab'              => 'settings',
					'settings-updated' => '1',
				),
				self::page_url()
			)
		);
		exit;
	}

	/**
	 * Render the screen: Proteus header band, tabs, then the chosen tab.
	 */
	public static function render_page(): void {
		if ( ! current_user_can( 'upload_files' ) ) {
			return;
		}

		$tabs = array( 'crop' => __( 'Crop', 'proteus-image-cropper' ) );
		if ( current_user_can( 'manage_options' ) ) {
			$tabs['settings'] = __( 'Settings', 'proteus-image-cropper' );
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only tab switch.
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'crop';
		if ( ! isset( $tabs[ $tab ] ) ) {
			$tab = 'crop';
		}

		$presets  = Proteus_Image_Cropper_Settings::get_presets();
		$settings = Proteus_Image_Cropper_Settings::get_settings();
		$engine   = Proteus_Image_Cropper_Processor::engine();
		$webp     = Proteus_Image_Cropper_Processor::supports_webp();
		?>
		<div class="wrap pic">
			<h1 class="screen-reader-text"><?php esc_html_e( 'Proteus Image Cropper', 'proteus-image-cropper' ); ?></h1>
			<header class="pic-head">
				<div class="pic-brand">
					<?php echo wp_kses( Proteus_Image_Cropper_Brand::emblem( 60 ), Proteus_Image_Cropper_Brand::allowed_svg() ); ?>
					<div class="pic-brand-text">
						<div class="pic-lockup">
							<span class="pic-wordmark">PROTEUS</span>
							<span class="pic-product"><?php echo esc_html( Proteus_Image_Cropper_Brand::PRODUCT ); ?></span>
						</div>
						<p class="pic-sub"><?php esc_html_e( 'Every image, in its next form', 'proteus-image-cropper' ); ?> <span class="pic-ver">v<?php echo esc_html( PROTEUS_IC_VERSION ); ?></span></p>
					</div>
				</div>
				<?php self::render_status( $engine, $webp ); ?>
			</header>
			<hr class="wp-header-end">

			<nav class="pic-tabs" aria-label="<?php esc_attr_e( 'Cropper[Next] sections', 'proteus-image-cropper' ); ?>">
				<?php foreach ( $tabs as $key => $label ) : ?>
					<a href="<?php echo esc_url( add_query_arg( 'tab', $key, self::page_url() ) ); ?>" class="pic-tab<?php echo $tab === $key ? ' is-active' : ''; ?>"<?php echo $tab === $key ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</nav>

			<div class="pic-body">
				<?php
				if ( 'settings' === $tab ) {
					// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display only.
					if ( isset( $_GET['settings-updated'] ) ) {
						echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Presets and defaults saved.', 'proteus-image-cropper' ) . '</p></div>';
					}
					self::render_settings( $presets, $settings, $webp );
				} else {
					self::render_crop( $presets, $settings, $webp );
				}
				?>
			</div>
		</div>
		<?php
	}

	/**
	 * The Crop tab.
	 *
	 * @param array<int,array<string,mixed>> $presets  Presets.
	 * @param array<string,mixed>            $settings Defaults.
	 * @param bool                           $webp     WebP support.
	 */
	private static function render_crop( array $presets, array $settings, bool $webp ): void {
		?>
		<p class="pic__intro"><?php esc_html_e( 'Upload an image, frame it at an exact size, and save the finished file straight to the Media Library. The original upload is not kept.', 'proteus-image-cropper' ); ?></p>
		<div class="pic__layout">
			<div class="pic__side">
				<section class="pic__panel">
					<h2><span class="pic__step">1</span> <?php esc_html_e( 'Choose an image', 'proteus-image-cropper' ); ?></h2>
					<label id="pic-drop" class="pic__drop" for="pic-file">
						<span class="dashicons dashicons-format-image" aria-hidden="true"></span>
						<strong><?php esc_html_e( 'Drop an image here', 'proteus-image-cropper' ); ?></strong>
						<span><?php esc_html_e( 'or click to browse — JPEG, PNG or WebP', 'proteus-image-cropper' ); ?></span>
						<input id="pic-file" type="file" accept="image/jpeg,image/png,image/webp" class="screen-reader-text" />
					</label>
					<p id="pic-source-meta" class="pic__meta" aria-live="polite"></p>
				</section>

				<section class="pic__panel">
					<h2><span class="pic__step">2</span> <?php esc_html_e( 'Output size', 'proteus-image-cropper' ); ?></h2>
					<p>
						<label for="pic-preset"><?php esc_html_e( 'Size', 'proteus-image-cropper' ); ?></label>
						<select id="pic-preset" class="widefat">
							<?php foreach ( $presets as $preset ) : ?>
								<option value="<?php echo esc_attr( $preset['id'] ); ?>">
									<?php echo esc_html( sprintf( '%s — %d × %d', $preset['label'], $preset['width'], $preset['height'] ) ); ?>
								</option>
							<?php endforeach; ?>
							<option value="custom"><?php esc_html_e( 'Custom size…', 'proteus-image-cropper' ); ?></option>
						</select>
					</p>
					<div id="pic-custom-size" class="pic__row" hidden>
						<p>
							<label for="pic-custom-width"><?php esc_html_e( 'Width (px)', 'proteus-image-cropper' ); ?></label>
							<input id="pic-custom-width" type="number" min="16" max="6000" step="1" value="1200" class="small-text" />
						</p>
						<p>
							<label for="pic-custom-height"><?php esc_html_e( 'Height (px)', 'proteus-image-cropper' ); ?></label>
							<input id="pic-custom-height" type="number" min="16" max="6000" step="1" value="800" class="small-text" />
						</p>
					</div>
					<div class="pic__row">
						<p>
							<label for="pic-format"><?php esc_html_e( 'Format', 'proteus-image-cropper' ); ?></label>
							<select id="pic-format">
								<option value="jpeg" <?php selected( $settings['format'], 'jpeg' ); ?>>JPEG</option>
								<?php if ( $webp ) : ?>
									<option value="webp" <?php selected( $settings['format'], 'webp' ); ?>>WebP</option>
								<?php endif; ?>
							</select>
						</p>
						<p>
							<label for="pic-quality"><?php esc_html_e( 'Quality', 'proteus-image-cropper' ); ?></label>
							<input id="pic-quality" type="number" min="40" max="100" step="1" value="<?php echo esc_attr( (string) $settings['quality'] ); ?>" class="small-text" /> %
						</p>
					</div>
				</section>

				<section class="pic__panel">
					<h2><span class="pic__step">3</span> <?php esc_html_e( 'Details', 'proteus-image-cropper' ); ?></h2>
					<p>
						<label for="pic-filename"><?php esc_html_e( 'File name', 'proteus-image-cropper' ); ?></label>
						<span class="pic__filename">
							<input id="pic-filename" type="text" class="widefat" spellcheck="false" />
							<span id="pic-ext" class="pic__ext">.jpg</span>
						</span>
					</p>
					<p>
						<label for="pic-title"><?php esc_html_e( 'Title', 'proteus-image-cropper' ); ?></label>
						<input id="pic-title" type="text" class="widefat" />
					</p>
					<p>
						<label for="pic-alt"><?php esc_html_e( 'Alt text', 'proteus-image-cropper' ); ?></label>
						<input id="pic-alt" type="text" class="widefat" />
						<span class="description"><?php esc_html_e( 'Describe the image for people who can’t see it. Helps SEO too.', 'proteus-image-cropper' ); ?></span>
					</p>
					<p>
						<label for="pic-caption"><?php esc_html_e( 'Caption (optional)', 'proteus-image-cropper' ); ?></label>
						<textarea id="pic-caption" rows="2" class="widefat"></textarea>
					</p>
					<div class="pic__actions">
						<button id="pic-save" type="button" class="button button-primary button-hero" disabled><?php esc_html_e( 'Crop and save to Media Library', 'proteus-image-cropper' ); ?></button>
					</div>
					<progress id="pic-progress" max="100" value="0" hidden></progress>
					<div id="pic-notice" class="pic__notice" role="status" aria-live="polite"></div>
				</section>
			</div>

			<div class="pic__main">
				<section class="pic__panel pic__stage">
					<div class="pic__stage-head">
						<h2><?php esc_html_e( 'Frame the shot', 'proteus-image-cropper' ); ?></h2>
						<span id="pic-output-label" class="pic__badge"></span>
					</div>
					<p class="description"><?php esc_html_e( 'Drag to move. Scroll or use the slider to zoom. Arrow keys nudge.', 'proteus-image-cropper' ); ?></p>
					<div class="pic__canvas-wrap">
						<canvas id="pic-canvas" width="900" height="600" tabindex="0" aria-label="<?php esc_attr_e( 'Crop preview. Use arrow keys to move and plus or minus to zoom.', 'proteus-image-cropper' ); ?>"></canvas>
						<div id="pic-empty" class="pic__empty"><?php esc_html_e( 'Your image will appear here.', 'proteus-image-cropper' ); ?></div>
					</div>
					<div class="pic__zoom">
						<span class="dashicons dashicons-search" aria-hidden="true"></span>
						<label for="pic-zoom" class="screen-reader-text"><?php esc_html_e( 'Zoom', 'proteus-image-cropper' ); ?></label>
						<input id="pic-zoom" type="range" min="1" max="5" step="0.01" value="1" disabled />
						<button id="pic-reset" type="button" class="button" disabled><?php esc_html_e( 'Reset', 'proteus-image-cropper' ); ?></button>
					</div>
					<p id="pic-crop-meta" class="pic__crop-meta" aria-live="polite"></p>
				</section>

				<section id="pic-results-wrap" class="pic__panel" hidden>
					<h2><?php esc_html_e( 'Saved this session', 'proteus-image-cropper' ); ?></h2>
					<ul id="pic-results" class="pic__results"></ul>
				</section>
			</div>
		</div>
		<?php
	}

	/**
	 * Server status line.
	 *
	 * @param string $engine Engine.
	 * @param bool   $webp   WebP support.
	 */
	private static function render_status( string $engine, bool $webp ): void {
		$labels = array(
			'imagick' => __( 'Imagick (best quality)', 'proteus-image-cropper' ),
			'gd'      => __( 'GD (standard quality)', 'proteus-image-cropper' ),
			''        => __( 'none available', 'proteus-image-cropper' ),
		);
		?>
		<ul class="pic__status">
			<li class="<?php echo esc_attr( '' === $engine ? 'is-bad' : 'is-good' ); ?>">
				<?php
				/* translators: %s: engine name. */
				echo esc_html( sprintf( __( 'Engine: %s', 'proteus-image-cropper' ), $labels[ $engine ] ?? $engine ) );
				?>
			</li>
			<li><?php echo esc_html( $webp ? __( 'WebP: yes', 'proteus-image-cropper' ) : __( 'WebP: no', 'proteus-image-cropper' ) ); ?></li>
			<li>
				<?php
				/* translators: %s: size. */
				echo esc_html( sprintf( __( 'Upload limit: %s', 'proteus-image-cropper' ), size_format( wp_max_upload_size() ) ) );
				?>
			</li>
		</ul>
		<?php
	}

	/**
	 * Presets and defaults form (administrators only).
	 *
	 * @param array<int,array<string,mixed>> $presets  Presets.
	 * @param array<string,mixed>            $settings Defaults.
	 * @param bool                           $webp     WebP support.
	 */
	private static function render_settings( array $presets, array $settings, bool $webp ): void {
		?>
		<section class="pic__settings pic__panel">
			<h2><?php esc_html_e( 'Size presets', 'proteus-image-cropper' ); ?></h2>
			<p class="description"><?php esc_html_e( 'The sizes offered on the Crop tab. Each saved image is cropped to exactly this width and height.', 'proteus-image-cropper' ); ?></p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="<?php echo esc_attr( self::SETTINGS_ACTION ); ?>" />
				<?php wp_nonce_field( self::SETTINGS_ACTION ); ?>

				<table class="widefat striped pic__preset-table">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Name', 'proteus-image-cropper' ); ?></th>
							<th><?php esc_html_e( 'Width (px)', 'proteus-image-cropper' ); ?></th>
							<th><?php esc_html_e( 'Height (px)', 'proteus-image-cropper' ); ?></th>
							<th><span class="screen-reader-text"><?php esc_html_e( 'Remove', 'proteus-image-cropper' ); ?></span></th>
						</tr>
					</thead>
					<tbody id="pic-preset-rows">
						<?php foreach ( $presets as $preset ) : ?>
							<?php self::preset_row( (string) $preset['label'], (int) $preset['width'], (int) $preset['height'] ); ?>
						<?php endforeach; ?>
					</tbody>
				</table>
				<template id="pic-preset-template"><?php self::preset_row( '', 1200, 800 ); ?></template>
				<p><button type="button" id="pic-add-preset" class="button"><?php esc_html_e( 'Add preset', 'proteus-image-cropper' ); ?></button></p>

				<h3><?php esc_html_e( 'Defaults', 'proteus-image-cropper' ); ?></h3>
				<p>
					<label for="pic-default-format"><?php esc_html_e( 'Format', 'proteus-image-cropper' ); ?></label>
					<select id="pic-default-format" name="default_format">
						<option value="jpeg" <?php selected( $settings['format'], 'jpeg' ); ?>>JPEG</option>
						<?php if ( $webp ) : ?>
							<option value="webp" <?php selected( $settings['format'], 'webp' ); ?>>WebP</option>
						<?php endif; ?>
					</select>
					<label for="pic-default-quality"><?php esc_html_e( 'Quality', 'proteus-image-cropper' ); ?></label>
					<input id="pic-default-quality" name="default_quality" type="number" min="40" max="100" value="<?php echo esc_attr( (string) $settings['quality'] ); ?>" class="small-text" /> %
				</p>
				<p>
					<label>
						<input type="checkbox" name="allow_upscale" value="1" <?php checked( $settings['allow_upscale'] ); ?> />
						<?php esc_html_e( 'Allow enlarging when the crop is smaller than the output (shows a warning)', 'proteus-image-cropper' ); ?>
					</label>
				</p>
				<p class="pic__settings-actions">
					<?php submit_button( __( 'Save presets and defaults', 'proteus-image-cropper' ), 'primary', 'submit', false ); ?>
					<button type="submit" name="restore_defaults" value="1" class="button-link pic__restore"><?php esc_html_e( 'Restore the original presets', 'proteus-image-cropper' ); ?></button>
				</p>
			</form>
		</section>
		<?php
	}

	/**
	 * One editable preset row.
	 *
	 * @param string $label  Name.
	 * @param int    $width  Width.
	 * @param int    $height Height.
	 */
	private static function preset_row( string $label, int $width, int $height ): void {
		?>
		<tr>
			<td><input type="text" name="preset_label[]" value="<?php echo esc_attr( $label ); ?>" class="widefat" placeholder="<?php esc_attr_e( 'e.g. Place hero', 'proteus-image-cropper' ); ?>" /></td>
			<td><input type="number" name="preset_width[]" value="<?php echo esc_attr( (string) $width ); ?>" min="16" max="6000" class="small-text" /></td>
			<td><input type="number" name="preset_height[]" value="<?php echo esc_attr( (string) $height ); ?>" min="16" max="6000" class="small-text" /></td>
			<td><button type="button" class="button-link pic__remove-preset" aria-label="<?php esc_attr_e( 'Remove preset', 'proteus-image-cropper' ); ?>"><span class="dashicons dashicons-trash" aria-hidden="true"></span></button></td>
		</tr>
		<?php
	}
}
