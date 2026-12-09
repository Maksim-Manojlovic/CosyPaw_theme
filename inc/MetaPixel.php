<?php
/**
 * MetaPixel — turns off Meta's automatic event setup for the shop's pixel.
 *
 * The pixel itself is the "Facebook for WooCommerce" plugin's: it prints the
 * base code and calls fbq('init') in wp_head. Left alone, fbevents.js also
 * sets itself up from the page ("autoConfig"): it reports every button click
 * as SubscribedButtonClick and reads the page's metadata, beside the events
 * the plugin sends on purpose. Meta reads the switch only if it is set before
 * init, so this prints the same base code at wp_head priority 1, ahead of the
 * plugin, and sets autoConfig off for this pixel. The plugin's own copy of the
 * base code then finds fbq already defined and steps aside; its init and
 * events queue behind the switch.
 *
 * Nothing is printed while the plugin is inactive: the base code alone would
 * load fbevents.js for a pixel nobody initialises.
 *
 * @package CosyPaw
 */

declare(strict_types=1);

namespace Theme;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * MetaPixel.
 */
final class MetaPixel {

	/**
	 * The shop's pixel, as the plugin initialises it. If the plugin is ever
	 * connected to another pixel, change it here (or filter
	 * `cosypaw_meta_pixel_id`): a switch for a different id does nothing.
	 */
	public const PIXEL_ID = '1445651924285954';

	/**
	 * Register the hook.
	 */
	public function __construct() {
		// Priority 1: before the plugin's base code and its fbq('init').
		add_action( 'wp_head', array( $this, 'print_script' ), 1 );
	}

	/**
	 * Print the base code and the autoConfig switch.
	 *
	 * @return void
	 */
	public function print_script(): void {
		echo $this->script(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built in script() from a digits-only id.
	}

	/**
	 * The script tag, or '' when there is no pixel to configure.
	 *
	 * @return string
	 */
	public function script(): string {
		if ( ! self::plugin_active() ) {
			return '';
		}

		$id = (string) apply_filters( 'cosypaw_meta_pixel_id', self::PIXEL_ID );
		if ( ! preg_match( '/^\d+$/', $id ) ) {
			return '';
		}

		return "<script>\n" .
			"!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?\n" .
			"n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;\n" .
			"n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;\n" .
			"t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,\n" .
			"document,'script','https://connect.facebook.net/en_US/fbevents.js');\n" .
			"fbq('set','autoConfig',false,'" . $id . "');\n" .
			"</script>\n";
	}

	/**
	 * Whether "Facebook for WooCommerce" is loaded.
	 *
	 * @return bool
	 */
	private static function plugin_active(): bool {
		return function_exists( 'facebook_for_woocommerce' ) || class_exists( '\WC_Facebookcommerce', false );
	}
}
