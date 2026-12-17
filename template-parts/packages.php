<?php
/**
 * The "Uzmi 3, plati 2" section: two package cards, the bundle already filled,
 * and the unboxing clip under it.
 *
 * Shared by the front page, the landing pages and the builder's own page
 * (page-napravi-paket.php), which passes `as_page`: the heading is then the
 * page's H1. The ads land here, so the first screen is the offer itself — the
 * heading and the two cards. It used to open on "Što više peškira, veća
 * ušteda" and the clip, with the cards a screen and a half lower, and half
 * the visitors from the ads never scrolled that far (93 of 181, 14-17 Dec).
 *
 * Both cards arrive filled (the towel from the ad first, the bestsellers after
 * it), so "Dodaj u korpu" works on the first tap; "Zameni" under a towel opens
 * the whole range in a dialog. The builder's script (BundleBuilder, booted
 * from landing.js) finds it by [data-bundle-builder], and every
 * [data-add-to-bundle] button on the page drops its motif in here.
 *
 * @package CosyPaw
 *
 * @var array $args \Theme\Storefront::context() output.
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$products    = (array) ( $args['products'] ?? array() );
$packages    = (array) ( $args['packages'] ?? array() );
$default_pkg = (string) ( $args['default_pkg'] ?? '' );
$selected    = (array) ( $args['selected'] ?? array() );
$free_min    = (int) ( $args['free_min'] ?? 0 );
$as_page     = ! empty( $args['as_page'] );
$title_tag   = $as_page ? 'h1' : 'h2';

if ( ! $packages ) {
	return;
}
?>
<?php
/*
 * The two cards: the package, and two of it. The pair is not a product of its
 * own — BundleBuilder adds it as two lines of the package (data-multi), and
 * the cart's package pricing bills the six towels as two packages. Its price
 * is therefore derived from the package's, never typed.
 *
 * The single (790) is still printed, hidden: the builder prices and splits a
 * bundle off every tier it can see, exactly as BundlePricing does in the cart,
 * and without it the two would quote different totals.
 */
$cosypaw_by_id  = array_column( $packages, null, 'id' );
$cosypaw_pack   = $cosypaw_by_id[ $default_pkg ] ?? null;
$cosypaw_single = $cosypaw_by_id['solo'] ?? null;

if ( null === $cosypaw_pack ) {
	return;
}

$cosypaw_qty     = (int) $cosypaw_pack['qty'];
$cosypaw_price   = (int) $cosypaw_pack['price'];
$cosypaw_two_qty = $cosypaw_qty * 2;
$cosypaw_two     = $cosypaw_price * 2;
$cosypaw_courier = class_exists( '\Theme\CheckoutSetup' ) ? \Theme\CheckoutSetup::courier_cost() : array();
$cosypaw_two_free = $free_min > 0 && $cosypaw_two >= $free_min;
$cosypaw_pack_free = $free_min > 0 && $cosypaw_price >= $free_min;
$cosypaw_heading = \Theme\Storefront::buy_button( $cosypaw_pack )['label'];

// "1.990 do 2.190 RSD": a range of totals, or one where the courier quotes one price.
$cosypaw_range = static function ( int $low, int $high ): string {
	return $low === $high
		? \Theme\Catalog::format_price( $low )
		/* translators: 1: lower amount, e.g. "1.990", 2: higher amount with currency, e.g. "2.190 RSD". */
		: sprintf( __( '%1$s do %2$s', 'cosypaw' ), number_format( $low, 0, ',', '.' ), \Theme\Catalog::format_price( $high ) );
};

$cosypaw_cards = array(
	array(
		'id'      => (string) $cosypaw_pack['id'],
		'qty'     => $cosypaw_qty,
		'price'   => $cosypaw_price,
		'old'     => (int) ( $cosypaw_pack['old'] ?? 0 ),
		'product' => (int) ( $cosypaw_pack['product_id'] ?? 0 ),
		'multi'   => false,
		'pressed' => true,
		'framed'  => false,
		'ship'    => $cosypaw_pack_free ? __( 'Dostava besplatna', 'cosypaw' ) : '',
		'note'    => ! $cosypaw_pack_free && $cosypaw_courier
			/* translators: %s: total with the courier's postage, e.g. "1.990 do 2.190 RSD". */
			? sprintf( __( 'Sa dostavom kuriru ukupno %s', 'cosypaw' ), $cosypaw_range( $cosypaw_price + $cosypaw_courier[0], $cosypaw_price + $cosypaw_courier[1] ) )
			: '',
	),
	array(
		'id'      => (string) $cosypaw_pack['id'] . '-x2',
		'qty'     => $cosypaw_two_qty,
		'price'   => $cosypaw_two,
		'old'     => (int) ( $cosypaw_pack['old'] ?? 0 ) * 2,
		'product' => (int) ( $cosypaw_pack['product_id'] ?? 0 ),
		'multi'   => true,
		'pressed' => false,
		'framed'  => true,
		'ship'    => $cosypaw_two_free ? __( 'Dostava besplatna', 'cosypaw' ) : '',
		'note'    => $cosypaw_two_free && $cosypaw_courier
			/* translators: %s: the courier's postage, e.g. "500 do 700 RSD". */
			? sprintf( __( 'Štediš %s poštarine', 'cosypaw' ), $cosypaw_range( $cosypaw_courier[0], $cosypaw_courier[1] ) )
			: '',
	),
);

// The bestsellers the builder fills a package with, as the gallery has them.
$cosypaw_sellable = array();
foreach ( $products as $p ) {
	if ( empty( $p['sold_out'] ) ) {
		$cosypaw_sellable[ (string) $p['id'] ] = true;
	}
}
$cosypaw_best = array_values(
	array_filter(
		( new \Theme\Catalog() )->bestseller_ids(),
		static fn( string $id ): bool => isset( $cosypaw_sellable[ $id ] )
	)
);
?>
<section id="paketi" class="packages">
	<div class="packages__inner">
		<div class="section__head packages__head">
			<<?php echo esc_attr( $title_tag ); ?> class="section__title"><?php echo esc_html( $cosypaw_heading ); ?></<?php echo esc_attr( $title_tag ); ?>>
		</div>

		<noscript>
			<?php // Nothing in the builder works without JS. ?>
			<style>.builder__reveal { display: none; }</style>
		</noscript>

		<?php
		// The gift step, while the New Year offer runs: the builder may say
		// that a towel more earns it.
		$cosypaw_gift_steps = class_exists( '\Theme\BlackFriday' ) && \Theme\BlackFriday::active()
			? implode( ',', array_map( 'intval', \Theme\BlackFriday::TIERS ) )
			: '';
		?>
		<div class="builder" id="napravi-paket" data-bundle-builder data-default-package="<?php echo esc_attr( $default_pkg ); ?>" data-free-min="<?php echo esc_attr( (string) $free_min ); ?>" data-gift-steps="<?php echo esc_attr( $cosypaw_gift_steps ); ?>" data-bestsellers="<?php echo esc_attr( implode( ',', $cosypaw_best ) ); ?>">

			<div class="pkg-grid pkg-grid--two" data-tiers>
				<?php if ( null !== $cosypaw_single ) : ?>
					<button
						type="button"
						class="pkg-card"
						data-package="<?php echo esc_attr( $cosypaw_single['id'] ); ?>"
						data-qty="1"
						data-name="<?php echo esc_attr( $cosypaw_single['name'] ); ?>"
						data-price="<?php echo esc_attr( (string) (int) $cosypaw_single['price'] ); ?>"
						<?php if ( ! empty( $cosypaw_single['product_id'] ) ) : ?>
						data-product-id="<?php echo esc_attr( (string) (int) $cosypaw_single['product_id'] ); ?>"
						<?php endif; ?>
						aria-pressed="false"
						hidden
					></button>
				<?php endif; ?>

				<?php foreach ( $cosypaw_cards as $cosypaw_card ) : ?>
					<?php
					/* translators: %d: number of towels, e.g. 3. */
					$cosypaw_name = sprintf( __( '%d peškirića', 'cosypaw' ), $cosypaw_card['qty'] );
					$cosypaw_per  = (int) round( $cosypaw_card['price'] / max( 1, $cosypaw_card['qty'] ) );
					?>
					<button
						type="button"
						class="pkg-card<?php echo $cosypaw_card['framed'] ? ' pkg-card--framed' : ''; ?>"
						data-package="<?php echo esc_attr( $cosypaw_card['id'] ); ?>"
						data-qty="<?php echo esc_attr( (string) $cosypaw_card['qty'] ); ?>"
						data-name="<?php echo esc_attr( $cosypaw_name ); ?>"
						data-price="<?php echo esc_attr( (string) $cosypaw_card['price'] ); ?>"
						data-price-fmt="<?php echo esc_attr( \Theme\Catalog::format_price( $cosypaw_card['price'] ) ); ?>"
						data-per-fmt="<?php echo esc_attr( \Theme\Catalog::format_price( $cosypaw_per ) . ' / ' . __( 'kom', 'cosypaw' ) ); ?>"
						<?php if ( $cosypaw_card['old'] > $cosypaw_card['price'] ) : ?>
						data-old-fmt="<?php echo esc_attr( \Theme\Catalog::format_price( $cosypaw_card['old'] ) ); ?>"
						<?php endif; ?>
						<?php if ( $cosypaw_card['product'] > 0 ) : ?>
						data-product-id="<?php echo esc_attr( (string) $cosypaw_card['product'] ); ?>"
						<?php endif; ?>
						<?php if ( $cosypaw_card['multi'] ) : ?>
						data-multi="1"
						<?php endif; ?>
						aria-pressed="<?php echo $cosypaw_card['pressed'] ? 'true' : 'false'; ?>"
					>
						<span class="pkg-card__ring" aria-hidden="true"></span>
						<span class="pkg-name"><?php echo esc_html( $cosypaw_name ); ?></span>
						<div class="pkg-price-row">
							<span class="pkg-price"><?php echo esc_html( \Theme\Catalog::format_price( $cosypaw_card['price'] ) ); ?></span>
							<?php if ( $cosypaw_card['old'] > $cosypaw_card['price'] ) : ?>
								<span class="pkg-old"><?php echo esc_html( \Theme\Catalog::format_price( $cosypaw_card['old'] ) ); ?></span>
							<?php endif; ?>
						</div>
						<?php if ( '' !== $cosypaw_card['ship'] ) : ?>
							<span class="pkg-freeship">
								<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 7h11v8H3zM14 10h4l3 3v2h-7z"/><circle cx="7" cy="18" r="1.6"/><circle cx="17.5" cy="18" r="1.6"/></svg>
								<?php echo esc_html( $cosypaw_card['ship'] ); ?>
							</span>
						<?php endif; ?>
						<?php if ( '' !== $cosypaw_card['note'] ) : ?>
							<span class="pkg-note-line"><?php echo esc_html( $cosypaw_card['note'] ); ?></span>
						<?php endif; ?>
					</button>
				<?php endforeach; ?>
			</div>

			<div class="builder__reveal" data-builder-step2>
			<div class="builder-card">
				<?php
				// The price and the button used to sit at the far end of the card,
				// a whole gallery below the towels they were pricing — two separate
				// screenfuls for one decision. They share a row with the slots now:
				// what is in the bundle, what it costs, and the way to buy it.
				?>
				<div class="builder-summary" data-builder-summary>
					<div class="builder-slots" data-slots></div>
					<div class="builder-cta">
						<div class="builder-cta__info">
							<div class="builder-cta__price">
								<span class="pkg-price" data-sel-price><?php echo esc_html( \Theme\Catalog::format_price( $selected['price'] ) ); ?></span>
								<span class="pkg-old" data-sel-old<?php echo empty( $selected['old'] ) ? ' hidden' : ''; ?>><?php echo esc_html( empty( $selected['old'] ) ? '' : \Theme\Catalog::format_price( (int) $selected['old'] ) ); ?></span>
							</div>
							<span class="builder-cta__meta"><span data-sel-name><?php echo esc_html( $selected['name'] ); ?></span> • <span data-sel-per><?php echo esc_html( \Theme\Catalog::format_price( $selected['per'] ) . ' / ' . __( 'kom', 'cosypaw' ) ); ?></span></span>
							<?php
							// Free delivery, measured against the total beside it:
							// how much is missing, or that this bundle already
							// ships free. BundleBuilder keeps it current as the
							// bundle grows; this is the opening state.
							if ( $free_min > 0 ) :
								$cosypaw_sel_price = (int) $selected['price'];
								$cosypaw_ship_free = $cosypaw_sel_price >= $free_min;
								?>
								<span class="builder-cta__ship<?php echo $cosypaw_ship_free ? ' is-free' : ''; ?>" data-sel-ship>
									<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 7h11v8H3zM14 10h4l3 3v2h-7z"/><circle cx="7" cy="18" r="1.6"/><circle cx="17.5" cy="18" r="1.6"/></svg>
									<span data-ship-text>
										<?php
										echo esc_html(
											$cosypaw_ship_free
												? __( 'Besplatna dostava', 'cosypaw' )
												: sprintf(
													/* translators: 1: formatted amount still missing, 2: formatted free-delivery threshold. */
													__( 'Još %1$s do besplatne dostave (od %2$s)', 'cosypaw' ),
													\Theme\Catalog::format_price( $free_min - $cosypaw_sel_price ),
													\Theme\Catalog::format_price( $free_min )
												)
										);
										?>
									</span>
								</span>
							<?php endif; ?>
						</div>
						<button type="button" class="pkg-cta builder-cta__btn" data-add-bundle>
							<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 7h13l-1.2 8.4a2 2 0 0 1-2 1.7H9.2a2 2 0 0 1-2-1.7L6 4H3"/><circle cx="9.5" cy="20" r="1.2"/><circle cx="16.5" cy="20" r="1.2"/></svg>
							<span data-cta-label><?php esc_html_e( 'Dodaj u korpu', 'cosypaw' ); ?></span>
						</button>
					</div>
				</div>

				<?php
				// The whole range, behind "Zameni" under a towel. It used to sit
				// open under the slots, and visitors tapped through it (49 taps on
				// towels, 5 on "Dodaj u korpu", 14-17 Dec) without ever filling
				// the package. Here a tap swaps the towel and closes the dialog.
				?>
				<dialog class="motif-picker" data-motif-picker aria-labelledby="motif-picker-title">
					<div class="motif-picker__panel">
						<div class="motif-picker__head">
							<h3 class="motif-picker__title" id="motif-picker-title"><?php esc_html_e( 'Izaberi peškir', 'cosypaw' ); ?></h3>
							<form method="dialog"><button type="submit" class="motif-picker__close" aria-label="<?php esc_attr_e( 'Zatvori', 'cosypaw' ); ?>">&times;</button></form>
						</div>
						<div class="builder-gallery" data-gallery>
							<?php foreach ( $products as $p ) : ?>
								<?php
								/*
								 * Sold out: the tile is shown, marked, but is not a
								 * button and carries no data-motif-id — BundleBuilder
								 * collects its motifs by that attribute, so a click,
								 * "Iznenadi me" and a ?motif= deep link all pass it by.
								 */
								if ( ! empty( $p['sold_out'] ) ) :
									?>
									<div class="motif-pick is-sold-out" aria-disabled="true">
										<img
											class="motif-pick__img"
											src="<?php echo esc_url( $p['image_sm'] ); ?>"
											width="360"
											height="360"
											alt=""
											loading="lazy"
											decoding="async"
										>
										<?php \Theme\Stock::badge(); ?>
										<span class="motif-pick__row">
											<span class="motif-pick__name"><?php echo esc_html( $p['name'] ); ?></span>
										</span>
									</div>
									<?php
									continue;
								endif;
								?>
								<button
									type="button"
									class="motif-pick"
									data-motif-id="<?php echo esc_attr( $p['id'] ); ?>"
									data-name="<?php echo esc_attr( $p['name'] ); ?>"
									data-image="<?php echo esc_url( $p['image_sm'] ); ?>"
									<?php if ( ! empty( $p['product_id'] ) ) : ?>
									data-product-id="<?php echo esc_attr( (string) (int) $p['product_id'] ); ?>"
									<?php endif; ?>
								>
									<?php
									// alt="" — the tile's name is already the button's
									// accessible text, right below the image.
									?>
									<img
										class="motif-pick__img"
										src="<?php echo esc_url( $p['image_sm'] ); ?>"
										width="360"
										height="360"
										alt=""
										loading="lazy"
										decoding="async"
									>
									<span class="motif-pick__row">
										<span class="motif-pick__name"><?php echo esc_html( $p['name'] ); ?></span>
										<span class="motif-pick__used" data-used hidden>0</span>
									</span>
									<span class="motif-pick__add" aria-hidden="true">
										<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
									</span>
								</button>
							<?php endforeach; ?>
						</div>
					</div>
				</dialog>
			</div>

			<span class="pkg-note"><?php esc_html_e( 'Plaćanje pouzećem • Dostava 2–4 radna dana', 'cosypaw' ); ?></span>
			</div><!-- /.builder__reveal -->

			<?php
			/*
			 * The bundle tray: the slots in miniature, floating where the cart
			 * pill sits, from the first towel picked until the bundle is in the
			 * cart, wherever the real slots are off screen. On a phone the
			 * gallery runs two screens
			 * below them, and a tap there used to change nothing in sight.
			 * BundleBuilder moves it to <body> and fills it; without the script
			 * it stays hidden, as there is nothing to mirror.
			 */
			?>
			<div class="bundle-tray" role="group" aria-label="<?php esc_attr_e( 'Tvoj paket', 'cosypaw' ); ?>" data-bundle-tray hidden>
				<button type="button" class="bundle-tray__jump" data-tray-jump>
					<span class="bundle-tray__thumbs" data-tray-thumbs aria-hidden="true"></span>
					<span class="bundle-tray__count" data-tray-count></span>
					<span class="screen-reader-text"><?php esc_html_e( 'Pogledaj svoj paket', 'cosypaw' ); ?></span>
				</button>
				<button type="button" class="bundle-tray__add" data-tray-add hidden>
					<span class="bundle-tray__add-label" data-tray-add-label><?php esc_html_e( 'Dodaj u korpu', 'cosypaw' ); ?></span>
					<span class="bundle-tray__price" data-tray-price></span>
				</button>
			</div>
		</div>

		<?php
		// The unboxing clip, under the builder on every page: above it, it
		// stood between the ad visitor and the prices.
		get_template_part( 'template-parts/gift-banner' );
		?>
	</div>
</section>
