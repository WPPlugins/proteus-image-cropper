<?php
/**
 * Remove plugin settings. Saved images stay in the Media Library.
 *
 * @package ProteusImageCropper
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'proteus_image_cropper_presets' );
delete_option( 'proteus_image_cropper_settings' );
