<?php
/**
 * Proteus brand for Cropper[Next]: the Firebird emblem and the HTML allowed in it.
 * Artwork matches the other Proteus plugins; edit the brand source, not these strings.
 *
 * @package ProteusImageCropper
 */

defined( 'ABSPATH' ) || exit;

/**
 * Brand helpers.
 */
class Proteus_Image_Cropper_Brand {

	const PRODUCT = 'Cropper[Next]';

	/**
	 * The Firebird emblem as inline SVG.
	 *
	 * @param int    $size    Size in pixels.
	 * @param string $variant 'full', 'simple' or 'bare'.
	 */
	public static function emblem( int $size = 60, string $variant = 'full' ): string {
		static $n = 0;
		$n++;
	  $tpl = [
	    'full'   => '<svg width="%1$d" height="%1$d" viewBox="0 0 100 100" role="img" aria-label="Proteus"><defs><clipPath id="picpx%2$s"><rect width="100" height="100" rx="23"></rect></clipPath></defs><rect width="100" height="100" rx="23" fill="#14304A"></rect><g clip-path="url(#picpx%2$s)"><g transform="rotate(45 50 50) translate(50 50) scale(0.74) translate(-50 -54)"><line x1="33.5" y1="56" x2="33.5" y2="260" stroke="#FFD166" stroke-width="2.8"></line><line x1="66.5" y1="56" x2="66.5" y2="260" stroke="#FFD166" stroke-width="2.8"></line><line x1="29.5" y1="59" x2="29.5" y2="260" stroke="#FFB547" stroke-width="2.8"></line><line x1="70.5" y1="59" x2="70.5" y2="260" stroke="#FFB547" stroke-width="2.8"></line><line x1="25.5" y1="62" x2="25.5" y2="260" stroke="#FF6B2C" stroke-width="2.8"></line><line x1="74.5" y1="62" x2="74.5" y2="260" stroke="#FF6B2C" stroke-width="2.8"></line><line x1="21.5" y1="65" x2="21.5" y2="260" stroke="#E8402A" stroke-width="2.8"></line><line x1="78.5" y1="65" x2="78.5" y2="260" stroke="#E8402A" stroke-width="2.8"></line><polygon points="45.6,80 47.4,80 46.5,140" fill="#FFB547"></polygon><polygon points="48.9,84 51.1,84 50,144" fill="#FFD166"></polygon><polygon points="52.6,80 54.4,80 53.5,140" fill="#FF6B2C"></polygon><path d="M45 57 L55 57 L66 86 L57 77 L55 99 L50 81 L45 99 L43 77 L34 86 Z" fill="#FF6B2C"></path><path d="M47 59 L53 59 L58 78 L52.5 72 L50 88 L47.5 72 L42 78 Z" fill="#FFD166"></path><path d="M55.5 42 Q62.34 53.44 65 94 Q58.35 76.32 54.5 50 Z" fill="#FFD166"></path><path d="M44.5 42 Q37.66 53.44 35 94 Q41.65 76.32 45.5 50 Z" fill="#FFD166"></path><path d="M55.5 36 Q70.26 47.44 76 88 Q61.65 70.32 54.5 44 Z" fill="#FFB547"></path><path d="M44.5 36 Q29.74 47.44 24 88 Q38.35 70.32 45.5 44 Z" fill="#FFB547"></path><path d="M55.5 30 Q77.46 41 86 80 Q64.65 63 54.5 38 Z" fill="#FF6B2C"></path><path d="M44.5 30 Q22.54 41 14 80 Q35.35 63 45.5 38 Z" fill="#FF6B2C"></path><path d="M55.5 24 Q83.94 34.12 95 70 Q67.35 54.36 54.5 32 Z" fill="#E8402A"></path><path d="M44.5 24 Q16.06 34.12 5 70 Q32.65 54.36 45.5 32 Z" fill="#E8402A"></path><polygon points="50,10 57,30 54.5,58 50,67 45.5,58 43,30" fill="#2DE1C2"></polygon><polygon points="50,1 54.5,15 45.5,15" fill="#2DE1C2"></polygon><polygon points="50,19 52.5,31 50,49 47.5,31" fill="#FFF3DC"></polygon></g></g></svg>',
	    'simple' => '<svg width="%1$d" height="%1$d" viewBox="0 0 100 100" role="img" aria-label="Proteus"><defs><clipPath id="picpx%2$s"><rect width="100" height="100" rx="23"></rect></clipPath></defs><rect width="100" height="100" rx="23" fill="#14304A"></rect><g clip-path="url(#picpx%2$s)"><g transform="rotate(45 50 50) translate(50 50) scale(0.74) translate(-50 -54)"><path d="M45 57 L55 57 L66 86 L57 77 L55 99 L50 81 L45 99 L43 77 L34 86 Z" fill="#FF6B2C"></path><path d="M55.5 36 Q70.26 47.44 76 88 Q61.65 70.32 54.5 44 Z" fill="#FFB547"></path><path d="M44.5 36 Q29.74 47.44 24 88 Q38.35 70.32 45.5 44 Z" fill="#FFB547"></path><path d="M55.5 30 Q77.46 41 86 80 Q64.65 63 54.5 38 Z" fill="#FF6B2C"></path><path d="M44.5 30 Q22.54 41 14 80 Q35.35 63 45.5 38 Z" fill="#FF6B2C"></path><path d="M55.5 24 Q83.94 34.12 95 70 Q67.35 54.36 54.5 32 Z" fill="#FF6B2C"></path><path d="M44.5 24 Q16.06 34.12 5 70 Q32.65 54.36 45.5 32 Z" fill="#FF6B2C"></path><polygon points="50,10 57,30 54.5,58 50,67 45.5,58 43,30" fill="#2DE1C2"></polygon><polygon points="50,1 54.5,15 45.5,15" fill="#2DE1C2"></polygon></g></g></svg>',
	    'bare'   => '<svg width="%1$d" height="%1$d" viewBox="0 0 100 100" role="img" aria-label="Proteus"><g transform="rotate(45 50 50) translate(50 50) scale(0.92) translate(-50 -54)"><line x1="33.5" y1="56" x2="33.5" y2="260" stroke="#FFD166" stroke-width="2.8"></line><line x1="66.5" y1="56" x2="66.5" y2="260" stroke="#FFD166" stroke-width="2.8"></line><line x1="29.5" y1="59" x2="29.5" y2="260" stroke="#FFB547" stroke-width="2.8"></line><line x1="70.5" y1="59" x2="70.5" y2="260" stroke="#FFB547" stroke-width="2.8"></line><line x1="25.5" y1="62" x2="25.5" y2="260" stroke="#FF6B2C" stroke-width="2.8"></line><line x1="74.5" y1="62" x2="74.5" y2="260" stroke="#FF6B2C" stroke-width="2.8"></line><line x1="21.5" y1="65" x2="21.5" y2="260" stroke="#E8402A" stroke-width="2.8"></line><line x1="78.5" y1="65" x2="78.5" y2="260" stroke="#E8402A" stroke-width="2.8"></line><polygon points="45.6,80 47.4,80 46.5,140" fill="#FFB547"></polygon><polygon points="48.9,84 51.1,84 50,144" fill="#FFD166"></polygon><polygon points="52.6,80 54.4,80 53.5,140" fill="#FF6B2C"></polygon><path d="M45 57 L55 57 L66 86 L57 77 L55 99 L50 81 L45 99 L43 77 L34 86 Z" fill="#FF6B2C"></path><path d="M47 59 L53 59 L58 78 L52.5 72 L50 88 L47.5 72 L42 78 Z" fill="#FFD166"></path><path d="M55.5 42 Q62.34 53.44 65 94 Q58.35 76.32 54.5 50 Z" fill="#FFD166"></path><path d="M44.5 42 Q37.66 53.44 35 94 Q41.65 76.32 45.5 50 Z" fill="#FFD166"></path><path d="M55.5 36 Q70.26 47.44 76 88 Q61.65 70.32 54.5 44 Z" fill="#FFB547"></path><path d="M44.5 36 Q29.74 47.44 24 88 Q38.35 70.32 45.5 44 Z" fill="#FFB547"></path><path d="M55.5 30 Q77.46 41 86 80 Q64.65 63 54.5 38 Z" fill="#FF6B2C"></path><path d="M44.5 30 Q22.54 41 14 80 Q35.35 63 45.5 38 Z" fill="#FF6B2C"></path><path d="M55.5 24 Q83.94 34.12 95 70 Q67.35 54.36 54.5 32 Z" fill="#E8402A"></path><path d="M44.5 24 Q16.06 34.12 5 70 Q32.65 54.36 45.5 32 Z" fill="#E8402A"></path><polygon points="50,10 57,30 54.5,58 50,67 45.5,58 43,30" fill="#2DE1C2"></polygon><polygon points="50,1 54.5,15 45.5,15" fill="#2DE1C2"></polygon><polygon points="50,19 52.5,31 50,49 47.5,31" fill="#FFF3DC"></polygon></g></svg>',
	  ];
		$svg = sprintf( $tpl[ $variant ] ?? $tpl['full'], $size, 'c' . $n );
		return (string) preg_replace( '/ role="img" aria-label="[^"]*"/', ' aria-hidden="true" focusable="false"', $svg, 1 );
	}

	/**
	 * Tags and attributes allowed when printing the emblem.
	 *
	 * @return array<string,array<string,bool>>
	 */
	public static function allowed_svg(): array {
		$svg = array(
			'fill'         => true,
			'stroke'       => true,
			'stroke-width' => true,
			'transform'    => true,
			'clip-path'    => true,
			'id'           => true,
		);
		return array(
			'svg'      => $svg + array(
				'width'       => true,
				'height'      => true,
				'viewbox'     => true,
				'aria-hidden' => true,
				'focusable'   => true,
			),
			'g'        => $svg,
			'defs'     => array(),
			'clippath' => array( 'id' => true ),
			'path'     => $svg + array( 'd' => true ),
			'polygon'  => $svg + array( 'points' => true ),
			'line'     => $svg + array(
				'x1' => true,
				'x2' => true,
				'y1' => true,
				'y2' => true,
			),
			'rect'     => $svg + array(
				'width'  => true,
				'height' => true,
				'rx'     => true,
			),
		);
	}
}
