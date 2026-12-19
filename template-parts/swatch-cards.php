<?php
/**
 * One card per design, with a colour swatch per product: photo, name, price
 * and an AJAX add-to-cart for whichever colour is picked.
 *
 * Every colour is printed — its own photo, its own product link and its own
 * add-to-cart — and the swatches, plain radio buttons, choose which one shows.
 * The switch is CSS (`:has()` in landing.css), so it works without script and
 * the button can never add a colour other than the one on screen. Where
 * `:has()` is not supported the colours simply stack, each fully usable.
 *
 * Shared by the front page sections and the product line pages. A group may
 * bring its own `legend` (the Dugonja's "Izaberi drugara"), and a variant its
 * `head`, a picture shown in place of its colour dot. A group with a `cover`
 * (the Dugonja's group photograph) opens on it with no swatch picked; its
 * button leads to the product page, and picking a swatch shows that variant
 * in its place. The cover comes after the variants in the markup, so the
 * variants keep the positions the `:has()` rules count. A cover that is
 * `sold_out` is marked like a sold-out variant, with no button to pick on.
 *
 * A card with nothing left to sell comes after every card that can be bought,
 * the way the towels' grid is ordered (\Theme\Storefront::context()).
 *
 * @package CosyPaw
 *
 * @var array $args {
 *     @type array  $groups ProductLine::groups() output, plus any group shaped like it (Dugonja::group()).
 *     @type string $id     Prefix for the radio group names, unique on the page.
 * }
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$cosypaw_groups = (array) ( $args['groups'] ?? array() );
$cosypaw_prefix = sanitize_key( (string) ( $args['id'] ?? 'boja' ) );

if ( ! $cosypaw_groups ) {
	return;
}

// Sold-out cards last; each half keeps the order it was given in.
$cosypaw_sells  = static fn( array $group ): bool => (bool) array_filter( (array) $group['variants'], static fn( array $v ): bool => empty( $v['sold_out'] ) );
$cosypaw_groups = array_merge(
	array_filter( $cosypaw_groups, $cosypaw_sells ),
	array_filter( $cosypaw_groups, static fn( array $group ): bool => ! $cosypaw_sells( $group ) )
);

// Two cards share a row by default; one is centred and three get a row of
// their own, so no count leaves a card stranded beside an empty column.
$cosypaw_layout = array(
	1 => ' swatch-cards--single',
	3 => ' swatch-cards--three',
	4 => ' swatch-cards--four',
	5 => ' swatch-cards--five',
	6 => ' swatch-cards--six',
)[ count( $cosypaw_groups ) ] ?? '';
?>
<div class="swatch-cards<?php echo esc_attr( $cosypaw_layout ); ?>">
	<?php foreach ( $cosypaw_groups as $cosypaw_group ) : ?>
		<?php
		$cosypaw_variants = (array) $cosypaw_group['variants'];
		$cosypaw_name     = $cosypaw_prefix . '-' . sanitize_key( (string) $cosypaw_group['key'] );

		$cosypaw_cover = ! empty( $cosypaw_group['cover'] ) ? (array) $cosypaw_group['cover'] : array();

		// The card opens on the first colour that can be bought; a sold-out
		// one is still a swatch, and shows "Rasprodato" when picked. A card
		// with a cover opens on the cover, nothing picked.
		$cosypaw_open = $cosypaw_cover ? -1 : 0;
		foreach ( $cosypaw_cover ? array() : $cosypaw_variants as $cosypaw_i => $cosypaw_v ) {
			if ( empty( $cosypaw_v['sold_out'] ) ) {
				$cosypaw_open = $cosypaw_i;
				break;
			}
		}
		?>
		<div class="swatch-card<?php echo $cosypaw_cover ? ' swatch-card--cover' : ''; ?>">
			<?php if ( count( $cosypaw_variants ) > 1 ) : ?>
				<fieldset class="swatch-card__swatches">
					<legend class="swatch-card__legend"><?php echo esc_html( (string) ( $cosypaw_group['legend'] ?? __( 'Izaberi boju', 'cosypaw' ) ) ); ?></legend>
					<?php foreach ( $cosypaw_variants as $cosypaw_i => $cosypaw_v ) : ?>
						<label class="swatch<?php echo ! empty( $cosypaw_v['head'] ) ? ' swatch--head' : ''; ?>" title="<?php echo esc_attr( $cosypaw_v['color'] ); ?>">
							<input
								type="radio"
								class="swatch__input"
								name="<?php echo esc_attr( $cosypaw_name ); ?>"
								value="<?php echo esc_attr( $cosypaw_v['key'] ); ?>"
								<?php checked( $cosypaw_open, $cosypaw_i ); ?>
							>
							<?php if ( ! empty( $cosypaw_v['head'] ) ) : ?>
								<img class="swatch__dot swatch__dot--head" src="<?php echo esc_url( (string) $cosypaw_v['head'] ); ?>" alt="" width="40" height="40" loading="lazy" decoding="async">
							<?php else : ?>
								<span class="swatch__dot" style="--swatch: <?php echo esc_attr( $cosypaw_v['swatch'] ); ?>" aria-hidden="true"></span>
							<?php endif; ?>
							<span class="screen-reader-text"><?php echo esc_html( $cosypaw_v['color'] ); ?></span>
						</label>
					<?php endforeach; ?>
				</fieldset>
			<?php endif; ?>

			<?php foreach ( $cosypaw_variants as $cosypaw_v ) : ?>
				<div class="swatch-card__variant<?php echo ! empty( $cosypaw_v['sold_out'] ) ? ' is-sold-out' : ''; ?>">
					<?php
					// aria-hidden + tabindex="-1": the name below is the same link
					// with the accessible text; the photo would be a second,
					// unlabelled stop.
					?>
					<a class="cloth-card__media swatch-card__media" href="<?php echo esc_url( $cosypaw_v['permalink'] ); ?>" aria-hidden="true" tabindex="-1">
						<?php
						if ( $cosypaw_v['image_id'] > 0 ) {
							// The attachment carries its own descriptive alt, set
							// when the product was created; WordPress supplies the
							// srcset.
							echo wp_get_attachment_image(
								(int) $cosypaw_v['image_id'],
								'woocommerce_single',
								false,
								array(
									'class'    => 'cloth-card__img',
									'loading'  => 'lazy',
									'decoding' => 'async',
									'sizes'    => '(max-width: 560px) calc(100vw - 44px), 360px',
								)
							);
						}
						?>
					</a>
					<?php
					if ( ! empty( $cosypaw_v['sold_out'] ) ) {
						\Theme\Stock::badge();
					}
					?>
					<a class="cloth-card__name swatch-card__name" href="<?php echo esc_url( $cosypaw_v['permalink'] ); ?>"><?php echo esc_html( $cosypaw_v['name'] ); ?></a>
					<span class="cloth-card__price swatch-card__price"><?php echo esc_html( \Theme\Catalog::format_price( (int) $cosypaw_v['price'] ) ); ?></span>
					<?php if ( ! empty( $cosypaw_v['sold_out'] ) ) : ?>
						<span class="btn btn--primary cloth-card__buy swatch-card__buy is-sold-out" aria-disabled="true"><?php esc_html_e( 'Rasprodato', 'cosypaw' ); ?></span>
					<?php else : ?>
						<a
							href="<?php echo esc_url( $cosypaw_v['add_to_cart_url'] ); ?>"
							class="btn btn--primary cloth-card__buy swatch-card__buy add_to_cart_button ajax_add_to_cart"
							data-product_id="<?php echo esc_attr( (string) (int) $cosypaw_v['id'] ); ?>"
							data-quantity="1"
							rel="nofollow"
							aria-label="<?php echo esc_attr( sprintf( /* translators: %s: product name. */ __( 'Dodaj %s u korpu', 'cosypaw' ), $cosypaw_v['name'] ) ); ?>"
						><?php esc_html_e( 'Dodaj u korpu', 'cosypaw' ); ?></a>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>

			<?php if ( $cosypaw_cover ) : ?>
				<?php $cosypaw_cover_gone = ! empty( $cosypaw_cover['sold_out'] ); ?>
				<div class="swatch-card__cover<?php echo $cosypaw_cover_gone ? ' is-sold-out' : ''; ?>">
					<a class="cloth-card__media swatch-card__media" href="<?php echo esc_url( (string) $cosypaw_cover['permalink'] ); ?>" aria-hidden="true" tabindex="-1">
						<?php
						if ( ! empty( $cosypaw_cover['image_id'] ) ) {
							echo wp_get_attachment_image(
								(int) $cosypaw_cover['image_id'],
								'woocommerce_single',
								false,
								array(
									'class'    => 'cloth-card__img',
									'loading'  => 'lazy',
									'decoding' => 'async',
									'sizes'    => '(max-width: 560px) calc(100vw - 44px), 360px',
								)
							);
						}
						?>
					</a>
					<?php
					// Under the photograph, not on it: the promo photograph carries
					// its own headline in the top corner. "Rasprodato" does go on
					// it, as on every other card: there is no offer left to read.
					if ( $cosypaw_cover_gone ) :
						\Theme\Stock::badge();
					elseif ( ! empty( $cosypaw_cover['badge'] ) ) :
						?>
						<span class="swatch-card__badge"><?php echo esc_html( (string) $cosypaw_cover['badge'] ); ?></span>
					<?php endif; ?>
					<a class="cloth-card__name swatch-card__name" href="<?php echo esc_url( (string) $cosypaw_cover['permalink'] ); ?>"><?php echo esc_html( (string) $cosypaw_cover['name'] ); ?></a>
					<span class="cloth-card__price swatch-card__price"><?php echo esc_html( \Theme\Catalog::format_price( (int) $cosypaw_cover['price'] ) ); ?></span>
					<?php if ( $cosypaw_cover_gone ) : ?>
						<span class="btn btn--primary cloth-card__buy swatch-card__buy is-sold-out" aria-disabled="true"><?php esc_html_e( 'Rasprodato', 'cosypaw' ); ?></span>
					<?php else : ?>
						<a href="<?php echo esc_url( (string) $cosypaw_cover['permalink'] ); ?>" class="btn btn--primary cloth-card__buy swatch-card__buy"><?php echo esc_html( (string) $cosypaw_cover['button'] ); ?></a>
					<?php endif; ?>
				</div>
			<?php endif; ?>
		</div>
	<?php endforeach; ?>
</div>
