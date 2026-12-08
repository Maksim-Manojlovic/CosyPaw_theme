<?php
/**
 * Site footer — footer columns, cart drawer, toast, closing document.
 *
 * @package CosyPaw
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<footer class="site-footer">
	<div class="footer-inner">
		<div class="footer-grid">
			<div class="footer-brand">
				<div class="nav__brand">
					<?php \Theme\Setup::brand_logo( 'brand-logo--lg', true ); ?>
				</div>
				<p class="footer-brand__text"><?php esc_html_e( 'Mekani svet peškira. Ručno šiveni ljubimci koji čine svako kupatilo toplijim.', 'cosypaw' ); ?></p>
			</div>

			<div class="footer-col">
				<div class="footer-col__title"><?php esc_html_e( 'Brzi linkovi', 'cosypaw' ); ?></div>
				<div class="footer-links">
					<?php
					// The targets are homepage sections, so off the front page a
					// bare "#paketi" resolves against the current URL and goes
					// nowhere. Same home_url() prefix the header nav uses.
					// Scroll order, matching the header nav.
					$cosypaw_footer_links = array(
						'#galerija'      => __( 'Svi peškiri', 'cosypaw' ),
						'#paketi'        => __( 'Paketi', 'cosypaw' ),
						'#zasto'         => __( 'Zašto CosyPaw', 'cosypaw' ),
						// Last in scroll order, and the reason it is in the
						// footer at all: the ask lives in one section of the
						// front page, but the people looking for it arrive on
						// a product page from an old order or a DM. The footer
						// is the only chrome every one of those pages shares.
						'#ostavi-utisak' => __( 'Ostavi utisak', 'cosypaw' ),
					);

					/*
					 * The review block renders only where the motifs have real
					 * product pages behind them, because a review form is a
					 * WooCommerce product page. Unseeded, the anchor does not
					 * exist and the link would scroll to nothing — the same
					 * condition front-page.php tests, read from the same map.
					 */
					if ( ! class_exists( '\Theme\WooCommerce' ) || ! get_option( \Theme\WooCommerce::PRODUCT_MAP_OPTION, array() ) ) {
						unset( $cosypaw_footer_links['#ostavi-utisak'] );
					}

					$cosypaw_home_base = is_front_page() ? '' : home_url( '/' );
					foreach ( $cosypaw_footer_links as $cosypaw_anchor => $cosypaw_label ) {
						printf(
							'<a href="%1$s">%2$s</a>',
							esc_url( $cosypaw_home_base . $cosypaw_anchor ),
							esc_html( $cosypaw_label )
						);
					}
					?>
				</div>
			</div>

			<?php
			// The landing pages, from every page of the shop: the hubs the
			// header nav also links, under names that say what each sells. A
			// page that does not exist yet is left out.
			$cosypaw_hubs = array(
				'motivi'  => __( 'Dečiji peškiri', 'cosypaw' ),
				'dugi'    => __( 'Peškiri sa medom', 'cosypaw' ),
				'jastuci' => __( 'Cuddle Puff jastuci', 'cosypaw' ),
				'krpe'    => __( 'Magične krpe', 'cosypaw' ),
				'paketi'  => __( 'Poklon paketi', 'cosypaw' ),
				'pokloni' => __( 'Pokloni za bebu', 'cosypaw' ),
			);
			$cosypaw_hub_links = '';
			foreach ( $cosypaw_hubs as $cosypaw_key => $cosypaw_label ) {
				$cosypaw_url = class_exists( '\Theme\Pages' ) ? \Theme\Pages::url( $cosypaw_key ) : '';
				if ( '' !== $cosypaw_url ) {
					$cosypaw_hub_links .= sprintf( '<a href="%1$s">%2$s</a>', esc_url( $cosypaw_url ), esc_html( $cosypaw_label ) );
				}
			}
			?>
			<?php if ( '' !== $cosypaw_hub_links ) : ?>
				<nav class="footer-col" aria-label="<?php esc_attr_e( 'Kategorije', 'cosypaw' ); ?>">
					<div class="footer-col__title"><?php esc_html_e( 'Kategorije', 'cosypaw' ); ?></div>
					<div class="footer-links">
						<?php echo $cosypaw_hub_links; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?>
					</div>
				</nav>
			<?php endif; ?>

			<div class="footer-col">
				<div class="footer-col__title"><?php esc_html_e( 'Poručivanje', 'cosypaw' ); ?></div>
				<div class="footer-social">
					<a href="https://www.instagram.com/cosypaw_?igsh=MTQzZmgwenVhNWN3Zg%3D%3D&amp;utm_source=qr" target="_blank" rel="noopener noreferrer" class="footer-ig">
						<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="3.6"/><circle cx="17.4" cy="6.6" r="1.1" fill="currentColor" stroke="none"/></svg>
						@cosypaw
					</a>
					<a href="https://www.facebook.com/share/1GaYRT9U9n/" target="_blank" rel="noopener noreferrer" class="footer-ig">
						<svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M14 8h3V4h-3c-2.8 0-4 1.8-4 4.3V10H7v4h3v7h4v-7h3l1-4h-4V8.6c0-.4.3-.6.6-.6z"/></svg>
						Facebook
					</a>
					<a href="https://www.tiktok.com/@cosypaw_" target="_blank" rel="noopener noreferrer" class="footer-ig">
						<svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M16.5 3c.3 2.2 1.8 3.8 4 4v3.2c-1.5 0-2.9-.4-4-1.2v6.3a5.8 5.8 0 1 1-5.8-5.8c.3 0 .6 0 .9.1v3.3a2.6 2.6 0 1 0 1.7 2.4V3h3.2z"/></svg>
						TikTok
					</a>
				</div>
				<p class="footer-note"><?php echo wp_kses( __( 'Poruči preko DM-a ili korpe.<br>Plaćanje pouzećem.', 'cosypaw' ), array( 'br' => array() ) ); ?></p>
			</div>
		</div>

		<div class="footer-bottom">
			<span><?php printf( /* translators: %d: current year. */ esc_html__( '© %d CosyPaw · Mekani svet peškira', 'cosypaw' ), (int) gmdate( 'Y' ) ); ?></span>
			<span><?php esc_html_e( 'Ručni rad • Made with love', 'cosypaw' ); ?></span>
		</div>
	</div>
</footer>

<!-- Toast -->
<div class="toast" data-toast role="status" aria-live="polite" hidden>
	<span class="toast__check">
		<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="#3c6e60" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>
	</span>
	<span data-toast-msg></span>
</div>

<!-- Cart drawer -->
<div class="cart-drawer" data-cart-drawer hidden>
	<?php
	// A plain div, not a button: the panel traps focus, and a focusable overlay
	// would put a second "close" stop in the tab cycle. Pointer users get the
	// click-to-dismiss, keyboard users get Escape and the close button.
	?>
	<div class="cart-drawer__overlay" data-cart-close aria-hidden="true"></div>
	<aside class="cart-drawer__panel" data-cart-panel tabindex="-1" role="dialog" aria-modal="true" aria-label="<?php esc_attr_e( 'Tvoja korpa', 'cosypaw' ); ?>">
		<div class="cart-drawer__head">
			<span class="cart-drawer__title"><?php esc_html_e( 'Tvoja korpa', 'cosypaw' ); ?></span>
			<button type="button" class="cart-drawer__close" data-cart-close aria-label="<?php esc_attr_e( 'Zatvori', 'cosypaw' ); ?>">
				<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
			</button>
		</div>

		<div class="cart-drawer__body" data-cart-body>
			<div class="cart-empty" data-cart-empty>
				<div class="cart-empty__emoji" aria-hidden="true">🧺</div>
				<p class="cart-empty__title"><?php esc_html_e( 'Korpa je još prazna', 'cosypaw' ); ?></p>
				<p class="cart-empty__hint"><?php esc_html_e( 'Izaberi paket ili omiljeni peškir.', 'cosypaw' ); ?></p>
			</div>
			<div data-cart-items></div>
		</div>

		<div class="cart-foot" data-cart-foot hidden>
			<div class="cart-total-row">
				<span class="cart-total-label"><?php esc_html_e( 'Ukupno', 'cosypaw' ); ?></span>
				<span class="cart-total" data-cart-total>0 RSD</span>
			</div>
			<button type="button" class="cart-checkout" data-cart-checkout><?php esc_html_e( 'Nastavi ka plaćanju', 'cosypaw' ); ?></button>
		</div>
	</aside>
</div>

<?php wp_footer(); ?>
</body>
</html>
