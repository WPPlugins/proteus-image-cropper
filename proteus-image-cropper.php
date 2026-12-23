<?php
/**
 * Plugin Name:       Proteus Image Cropper - Exact-Size Images for Your Media Library
 * Plugin URI:        https://proteus.signalhousedigital.com.au/
 * Description:       Upload an image, crop and scale it to an exact size, and save the finished file straight to the Media Library.
 * Version:           1.0.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            Signal House Digital
 * Author URI:        https://signalhousedigital.com.au/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       proteus-image-cropper
 *
 * @package ProteusImageCropper
 */

defined( 'ABSPATH' ) || exit;

define( 'PROTEUS_IC_VERSION', '1.0.0' );
define( 'PROTEUS_IC_FILE', __FILE__ );
define( 'PROTEUS_IC_DIR', plugin_dir_path( __FILE__ ) );
define( 'PROTEUS_IC_URL', plugin_dir_url( __FILE__ ) );
define( 'PROTEUS_IC_SLUG', 'proteus-image-cropper' );

require_once PROTEUS_IC_DIR . 'includes/class-proteus-image-cropper-brand.php';
require_once PROTEUS_IC_DIR . 'includes/class-proteus-image-cropper-settings.php';
require_once PROTEUS_IC_DIR . 'includes/class-proteus-image-cropper-processor.php';
require_once PROTEUS_IC_DIR . 'includes/class-proteus-image-cropper-admin.php';

add_action( 'plugins_loaded', array( 'Proteus_Image_Cropper_Admin', 'init' ) );
add_action( 'plugins_loaded', array( 'Proteus_Image_Cropper_Processor', 'init' ) );
