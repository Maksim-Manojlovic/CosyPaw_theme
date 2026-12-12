<?php
/**
 * CheckoutAssurance — three small badges beside the checkout's title.
 *
 * A first-time buyer lands on "Plaćanje" with three questions: when do I
 * pay, when does it arrive, is this safe. The answers used to wait above
 * "Naručite", a long scroll down on a phone. They now sit in the title row,
 * one line of icon and a few words each, so they are seen on arrival and
 * cost the form almost no height.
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
		// templates/page.php fires it right after a WooCommerce page's <h1>.
		add_action( 'cosypaw_page_hero_after_title', array( $this, 'render' ) );
	}

	/**
	 * The badges, in reading order.
	 *
	 * The labels are as short as they can be and still read on their own
	 * beside the icon: all three fit one line on a 360px phone. `hidden` is
	 * read only by a screen reader, which has no icon to lean on.
	 *
	 * @return array<int,array{icon:string,label:string,hidden:string}>
	 */
	public function badges(): array {
		return array(
			array(
				'icon'   => 'cash',
				'label'  => __( 'Plaćanje pouzećem', 'cosypaw' ),
				'hidden' => '',
			),
			array(
				'icon'   => 'truck',
				'label'  => __( '2–4 dana', 'cosypaw' ),
				'hidden' => __( 'Isporuka:', 'cosypaw' ),
			),
			array(
				'icon'   => 'shield',
				'label'  => __( 'Bezbedno', 'cosypaw' ),
				'hidden' => __( 'Kupovina:', 'cosypaw' ),
			),
		);
	}

	/**
	 * Print the badges on the checkout form, not on the order-received page
	 * (which is the checkout too, as far as is_checkout() is concerned).
	 *
	 * @return void
	 */
	public function render(): void {
		if ( ! function_exists( 'is_checkout' ) || ! is_checkout() ) {
			return;
		}
		if ( function_exists( 'is_order_received_page' ) && is_order_received_page() ) {
			return;
		}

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
				'<li class="checkout-assurance__item"><span class="checkout-assurance__icon"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">%1$s</svg></span>%2$s%3$s</li>',
				self::ICONS[ $badge['icon'] ],
				'' !== $badge['hidden'] ? '<span class="screen-reader-text">' . esc_html( $badge['hidden'] ) . ' </span>' : '',
				esc_html( $badge['label'] )
			);
		}

		return '<ul class="checkout-assurance">' . $items . '</ul>';
	}
}
