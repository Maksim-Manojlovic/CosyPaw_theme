<?php
/**
 * CheckoutAssurance — three badges directly above "Naručite".
 *
 * The button is where a first order is decided, and on a phone it sits a long
 * scroll below the last line that said how paying and delivery work. The
 * badges repeat the three answers a first-time buyer looks for right there:
 * when do I pay, when does it arrive, is this safe.
 *
 * Every badge states a fact the shop already promises elsewhere — cash on
 * delivery is the only gateway (CheckoutSetup), "2–4 dana" is the delivery
 * line on every product page. Nothing here is a guarantee the courier could
 * break: "zagarantovana" would be a promise the shop does not control.
 *
 * @package CosyPaw
 */

declare(strict_types=1);

namespace Theme;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CheckoutAssurance.
 */
final class CheckoutAssurance {

	/**
	 * SVG icon bodies (24×24, stroked), by badge.
	 *
	 * @var array<string,string>
	 */
	private const ICONS = array(
		// Banknote.
		'cash'   => '<rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="2.6"/><path d="M6 10v4M18 10v4"/>',
		// Delivery van.
		'truck'  => '<path d="M3 7h11v8H3zM14 10h4l3 3v2h-7z"/><circle cx="7" cy="18" r="1.6"/><circle cx="17.5" cy="18" r="1.6"/>',
		// Shield with a check.
		'shield' => '<path d="M12 3l8 3v6c0 4.5-3.4 8-8 9-4.6-1-8-4.5-8-9V6z"/><path d="M8.5 12l2.5 2.5 4.5-5"/>',
	);

	/**
	 * Constructor — registers the hook.
	 */
	public function __construct() {
		// Inside the payment box, after the privacy note and before the
		// button. The box is re-rendered on every order-review refresh, so
		// the badges come back with it without a fragment of their own.
		add_action( 'woocommerce_review_order_before_submit', array( $this, 'render' ) );
	}

	/**
	 * The badges, in reading order.
	 *
	 * @return array<int,array{icon:string,title:string,text:string}>
	 */
	public function badges(): array {
		return array(
			array(
				'icon'  => 'cash',
				'title' => __( 'Plaćanje pouzećem', 'cosypaw' ),
				'text'  => __( 'kad paket stigne', 'cosypaw' ),
			),
			array(
				'icon'  => 'truck',
				'title' => __( 'Isporuka 2–4 dana', 'cosypaw' ),
				'text'  => __( 'širom Srbije', 'cosypaw' ),
			),
			array(
				'icon'  => 'shield',
				'title' => __( 'Bezbedna kupovina', 'cosypaw' ),
				'text'  => __( 'bez unosa kartice', 'cosypaw' ),
			),
		);
	}

	/**
	 * Print the badges.
	 *
	 * @return void
	 */
	public function render(): void {
		echo $this->markup(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in markup().
	}

	/**
	 * The badges as HTML.
	 *
	 * @return string
	 */
	public function markup(): string {
		$items = '';

		foreach ( $this->badges() as $badge ) {
			$items .= sprintf(
				'<li class="checkout-assurance__item"><span class="checkout-assurance__icon"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">%1$s</svg></span><strong class="checkout-assurance__title">%2$s</strong><span class="checkout-assurance__text">%3$s</span></li>',
				self::ICONS[ $badge['icon'] ],
				self::keep_range( esc_html( $badge['title'] ) ),
				esc_html( $badge['text'] )
			);
		}

		return '<ul class="checkout-assurance">' . $items . '</ul>';
	}

	/**
	 * Hold a range like "2–4 dana" together on one line.
	 *
	 * A browser may break after an en dash, and in a ~100px column on a
	 * phone it did: "Isporuka 2–" over "4 dana". A word joiner after the dash
	 * and a no-break space before the unit keep the range whole; the line
	 * still breaks before it, after "Isporuka".
	 *
	 * @param string $text Escaped text.
	 * @return string
	 */
	private static function keep_range( string $text ): string {
		return (string) preg_replace( '/(\d)–(\d+) /u', "\$1–\u{2060}\$2\u{00A0}", $text );
	}
}
