<?php
/**
 * Upsell — the package argument on the three pages that were not making it.
 *
 * The shop's whole offer is "the more towels, the cheaper each one gets". The
 * landing says so, the product page says so, and the floating pill says so.
 * The cart, the checkout and the thank-you page said nothing at all — and
 * those are the only three views a visitor reaches *after* they have already
 * decided to spend money, which is the cheapest moment there is to sell one
 * more towel.
 *
 * Every number here is derived, never authored. The marginal price of the next
 * towel comes from BundlePricing's own plan, so the two can never disagree,
 * and the free-delivery threshold is read off the shipping method that will
 * actually grant it rather than copied from the design. A reprice in wp-admin
 * moves both, or silences them; it cannot leave a claim behind that the
 * checkout will not honour. Where a number cannot be resolved this module
 * renders nothing, which is the honest outcome — an offer the cart cannot keep
 * is worse than no offer.
 *
 * @package CosyPaw
 */

declare(strict_types=1);

namespace Theme;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Upsell.
 */
final class Upsell {

	/**
	 * Query flag that keeps an add-to-cart on the page it was clicked from.
	 *
	 * Without it WooCommerce::add_to_cart_redirect() sends every add to the
	 * product page — right for a click in the motif grid, wrong for a click in
	 * the cart, which would answer "one more, please" by throwing the cart
	 * away and showing a product. Read back in that method; the value is an
	 * allowlisted page name, never a URL, so it can carry no open redirect.
	 *
	 * @var string
	 */
	public const STAY_PARAM = 'cosypaw-stay';

	/**
	 * Stay-here values.
	 *
	 * @var string
	 */
	public const STAY_CART     = 'cart';
	public const STAY_CHECKOUT = 'checkout';

	/**
	 * POST field of the cart's "Dodaj još N" button, and its nonce action.
	 *
	 * @var string
	 */
	public const FILL_FIELD = 'cosypaw_fill';

	/**
	 * Most towels the fill button adds: two packages' worth.
	 *
	 * @var int
	 */
	private const FILL_MAX = 6;

	/**
	 * How many motifs the thank-you page offers.
	 *
	 * Three: one row on a phone, and few enough to read as a suggestion rather
	 * than a second catalogue on a page whose job is already done.
	 *
	 * @var int
	 */
	private const PICKS = 3;

	/**
	 * Theme text domain.
	 *
	 * @var string
	 */
	private string $text_domain;

	/**
	 * Package pricing — the source of every marginal price quoted here.
	 *
	 * @var BundlePricing
	 */
	private BundlePricing $pricing;

	/**
	 * Catalog data provider.
	 *
	 * @var Catalog
	 */
	private Catalog $catalog;

	/**
	 * Memoised product id => catalog motif row, for the current request.
	 *
	 * @var array<int,array<string,mixed>>|null
	 */
	private ?array $motifs = null;

	/**
	 * Constructor.
	 *
	 * @param string        $text_domain Theme text domain.
	 * @param BundlePricing $pricing     Package pricing module.
	 * @param Catalog       $catalog     Catalog data provider.
	 */
	public function __construct( string $text_domain, BundlePricing $pricing, Catalog $catalog ) {
		$this->text_domain = $text_domain;
		$this->pricing     = $pricing;
		$this->catalog     = $catalog;

		// Inside the collaterals, under the totals. Beside them it was a 380px
		// column showing three towels out of thirteen, with its arrows doing
		// the rest of the work; across the whole width the range is read at a
		// glance. Priority 20 puts it after the cross-sells and the totals,
		// which is the order the stacked grid then reads top to bottom.
		add_action( 'woocommerce_cart_collaterals', array( $this, 'cart_panel' ), 20 );

		// Under the checkout form, not above it. Above, the strip and the gift
		// ladder together pushed the first field below the fold on a phone,
		// and the form is what the buyer came to this page to fill in. Down
		// here the offer is read by whoever scrolls past the order.
		//
		// The tiles are still links, and following one reloads the page and
		// drops a half-typed name and phone. CheckoutUpsell.js adds the towel
		// over AJAX instead and asks the checkout to refresh, so the form is
		// never left; the link is only what a visitor without script gets.
		add_action( 'woocommerce_after_checkout_form', array( $this, 'checkout_panel' ), 5 );

		// The refresh that follows an add (or any change to the order) brings
		// a fresh strip back with it: the towel just added leaves the rail, and
		// the next-towel price moves on.
		add_filter( 'woocommerce_update_order_review_fragments', array( $this, 'checkout_fragment' ) );

		// An empty cart offers one thing: a link back to the shop. The towels
		// themselves answer better than a link to the page that lists them.
		//
		// On the content, because an empty cart has no hook to sit on. The cart
		// is a plain page holding [woocommerce_cart], so it never reaches the
		// product templates that fire woocommerce_after_main_content, and the
		// one action cart-empty.php does fire — woocommerce_cart_is_empty —
		// runs above the "Return to shop" button, where the strip would sit on
		// top of the message it answers. Priority 20 is after the shortcode has
		// been expanded at 11, so this appends to a rendered cart.
		add_filter( 'the_content', array( $this, 'append_empty_cart_picks' ), 20 );

		add_action( 'woocommerce_thankyou', array( $this, 'thankyou_picks' ), 15 );

		// The free towel, on the totals table and above the delivery row at 10.
		// The panel under the totals has said it since the marginal price
		// learned to be zero, but the panel is a paragraph beside a strip of
		// twenty photographs, and this is a shopper who has already decided to
		// pay. The one table they are certainly reading gets the sentence too,
		// in three words, next to the number it does not change.
		add_action( 'woocommerce_cart_totals_before_order_total', array( $this, 'cart_free_towel_row' ), 5 );

		// Inside the totals table, directly above "Ukupno". The offer panel in
		// the collaterals already carried the progress bar, but it sits beside
		// the totals rather than in them — and the one number a shopper reads
		// is the last row of that table. A cart of 2.080 in towels with a 100
		// RSD package saving prints "Ukupno 1.980" under a promise that says
		// "preko 2.000", which reads as a threshold missed by 20 dinars when it
		// was in fact cleared. The verdict belongs on the same table as the
		// number that contradicts it.
		add_action( 'woocommerce_cart_totals_before_order_total', array( $this, 'cart_shipping_row' ) );

		// Directly above "Naručite": what the buyer hands the courier. The
		// order's own "Ukupno" leaves the postage out, because the courier
		// collects it, so an order the courier charges 1.990–2.190 for read
		// "Ukupno 1.490 RSD" on the last screen before the button. Inside the
		// payment block, which the order review's refresh redraws, so the line
		// follows every change to the order.
		add_action( 'woocommerce_review_order_before_submit', array( $this, 'checkout_total_line' ) );

		// The cart's "Dodaj još N" button posts here. On wp_loaded, where
		// WooCommerce handles its own cart forms, so the redirect that follows
		// is the usual post/redirect/get.
		add_action( 'wp_loaded', array( $this, 'handle_fill' ), 25 );
	}

	/* ---------------------------------------------------------------------
	 * "Dodaj još N": the towels that make delivery free, in one tap.
	 * ------------------------------------------------------------------- */

	/**
	 * The towels that take this cart to free delivery, and what it then costs.
	 *
	 * The cart used to offer a row of single towels with arrows. From 9 to 17
	 * December 2026 20 of the 38 taps in the cart were on those arrows, and
	 * "Dodaj" was never pressed; a single towel took the 2+1 package to 2.280,
	 * which does not reach free delivery at 2.980 anyway. This is the one
	 * step that does: as many towels as reach the bar, plus any the packages
	 * then give for nothing (three towels to a package of three reach the bar
	 * at five, and the sixth is free).
	 *
	 * The towels are the bestsellers the cart does not hold yet.
	 *
	 * @return array{count:int,motifs:array<int,int>,names:array<int,string>,total:int,now:string}|null
	 *         count: towels added; motifs: their product ids; names: their
	 *         names; total: what the courier then collects; now: what the
	 *         courier collects today, as a postage range. Null where there is
	 *         nothing to offer.
	 */
	public function fill_offer(): ?array {
		$cart = $this->cart();

		if ( null === $cart || $cart->is_empty() ) {
			return null;
		}

		$shipping = $this->free_shipping();
		$range    = class_exists( CheckoutSetup::class ) ? CheckoutSetup::courier_cost() : array();
		$towels   = $this->pricing->cart_towels( $cart );
		$base     = $this->pricing->charged( $towels );

		if ( null === $shipping || 'gap' !== $shipping['state'] || ! $range || $towels < 1 || $base < 1 ) {
			return null;
		}

		$add   = 0;
		$extra = 0;

		while ( $extra < $shipping['gap'] && $add < self::FILL_MAX ) {
			++$add;
			$extra = $this->pricing->charged( $towels + $add ) - $base;
		}

		if ( $extra < $shipping['gap'] ) {
			return null;
		}

		// Towels the packages now give for nothing come along.
		while ( $add < self::FILL_MAX && $this->pricing->charged( $towels + $add + 1 ) - $base === $extra ) {
			++$add;
		}

		$picks = array_slice( $this->fill_motifs(), 0, $add, true );

		if ( count( $picks ) < $add ) {
			return null;
		}

		$now = (int) round( (float) $cart->get_cart_contents_total() + (float) $cart->get_fee_total() );

		return array(
			'count'  => $add,
			'motifs' => array_keys( $picks ),
			'names'  => array_values( array_map( static fn( array $m ): string => (string) ( $m['name'] ?? '' ), $picks ) ),
			'total'  => $now + $extra,
			'now'    => $range[0] === $range[1]
				? Catalog::format_price( $now + $range[0] )
				/* translators: 1: lower total, e.g. "1.990", 2: higher total with currency, e.g. "2.190 RSD". */
				: sprintf( __( '%1$s do %2$s', 'cosypaw' ), number_format( $now + $range[0], 0, ',', '.' ), Catalog::format_price( $now + $range[1] ) ),
		);
	}

	/**
	 * Sellable towels the cart does not hold, bestsellers first.
	 *
	 * A towel inside a package counts as held: it rides on the package as
	 * item data, so the product ids alone would offer it a second time.
	 *
	 * @return array<int,array<string,mixed>> Product id => motif row.
	 */
	private function fill_motifs(): array {
		$cart = $this->cart();
		$held = array();

		foreach ( null !== $cart ? $cart->get_cart() : array() as $item ) {
			foreach ( explode( ',', (string) ( $item['cosypaw_motifs'] ?? '' ) ) as $id ) {
				$held[ trim( $id ) ] = true;
			}
		}

		$free    = array();
		$in_cart = $this->cart_motif_ids();

		foreach ( $this->motifs() as $product_id => $motif ) {
			if ( ! isset( $held[ (string) ( $motif['id'] ?? '' ) ] ) && ! in_array( $product_id, $in_cart, true ) ) {
				$free[ (string) ( $motif['id'] ?? '' ) ] = array( $product_id, $motif );
			}
		}

		$out = array();

		foreach ( array_merge( $this->catalog->bestseller_ids(), array_keys( $free ) ) as $id ) {
			if ( isset( $free[ $id ] ) && ! isset( $out[ $free[ $id ][0] ] ) ) {
				$out[ $free[ $id ][0] ] = $free[ $id ][1];
			}
		}

		return $out;
	}

	/**
	 * Put the fill offer's towels in the cart.
	 *
	 * Worked out again here rather than taken from the request, so the
	 * request names no products and cannot add anything the button did not
	 * offer.
	 *
	 * @return bool Whether every towel went in.
	 */
	public function fill_cart(): bool {
		$cart  = $this->cart();
		$offer = $this->fill_offer();

		if ( null === $cart || null === $offer ) {
			return false;
		}

		$ok = true;

		foreach ( $offer['motifs'] as $product_id ) {
			$ok = $this->add_offered( $cart, (int) $product_id ) && $ok;
		}

		return $ok;
	}

	/**
	 * Put one offered towel in the cart: the fill button's, and the mini
	 * cart's "Dodaj".
	 *
	 * The penguin is a variable product, and WooCommerce refuses its parent
	 * without a colour: it goes in by the first colour on sale, as its card
	 * lists them. Every other towel is a simple product.
	 *
	 * @param \WC_Cart $cart       The cart.
	 * @param int      $product_id Motif product id.
	 * @return bool Whether it went in.
	 */
	public function add_offered( \WC_Cart $cart, int $product_id ): bool {
		$variation    = $this->motif_variation( $product_id );
		$variation_id = (int) ( $variation['variation_id'] ?? 0 );
		$variation    = $variation_id > 0 ? array( 'attribute_' . PenguinColours::ATTRIBUTE_KEY => (string) $variation['value'] ) : array();

		/** This filter is documented in woocommerce/includes/class-wc-form-handler.php */
		$valid = (bool) apply_filters( 'woocommerce_add_to_cart_validation', true, $product_id, 1, $variation_id, $variation );

		return $valid && false !== $cart->add_to_cart( $product_id, 1, $variation_id, $variation );
	}

	/**
	 * The colour an offered motif goes into the cart in, by product id.
	 *
	 * @param int $product_id Motif product id.
	 * @return array{variation_id:int,value:string}|null
	 */
	private function motif_variation( int $product_id ): ?array {
		return $this->motif_colour( $this->motifs()[ $product_id ] ?? array() );
	}

	/**
	 * The colour a motif goes into the cart in: the first its row lists
	 * (PenguinColours::card_colours(), on sale only, in the product page's
	 * order), or null for a motif without colours.
	 *
	 * @param array<string,mixed> $motif Catalogue row.
	 * @return array{variation_id:int,value:string}|null
	 */
	private function motif_colour( array $motif ): ?array {
		foreach ( (array) ( $motif['colours'] ?? array() ) as $colour ) {
			$id = (int) ( $colour['variation_id'] ?? 0 );

			if ( $id > 0 && '' !== (string) ( $colour['value'] ?? '' ) ) {
				return array(
					'variation_id' => $id,
					'value'        => (string) $colour['value'],
				);
			}
		}

		return null;
	}

	/**
	 * The cart page's button, posted.
	 *
	 * @return void
	 */
	public function handle_fill(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- checked on the next line.
		if ( empty( $_POST[ self::FILL_FIELD ] ) ) {
			return;
		}

		$nonce = isset( $_POST[ self::FILL_FIELD . '_nonce' ] ) ? sanitize_text_field( wp_unslash( $_POST[ self::FILL_FIELD . '_nonce' ] ) ) : '';

		// An expired form adds nothing and leaves the cart page to load as usual.
		if ( ! wp_verify_nonce( $nonce, self::FILL_FIELD ) ) {
			return;
		}

		$this->fill_cart();

		wp_safe_redirect( function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/' ) );
		exit;
	}

	/**
	 * The fill offer as a button: a form on the cart page, an AJAX button in
	 * the mini cart.
	 *
	 * @param array<string,mixed> $offer fill_offer().
	 * @param bool                $form  Whether to wrap it in its own form.
	 * @return string
	 */
	public static function fill_button( array $offer, bool $form ): string {
		$button = sprintf(
			'<button type="%1$s" class="btn btn--primary cosypaw-fill__btn"%2$s>' .
				'<span class="cosypaw-fill__main">%3$s</span>' .
				'<span class="cosypaw-fill__sub">%4$s</span>' .
			'</button>',
			$form ? 'submit' : 'button',
			$form ? ' name="' . esc_attr( self::FILL_FIELD ) . '" value="1"' : ' data-fill',
			/* translators: %d: towels added, e.g. 3. */
			esc_html( sprintf( __( 'Dodaj još %d', 'cosypaw' ), (int) $offer['count'] ) ),
			esc_html(
				sprintf(
					/* translators: 1: total with delivery after the add, e.g. "2.980 RSD", 2: today's total with postage, e.g. "1.990 do 2.190 RSD". */
					__( 'kuriru ukupno %1$s sa dostavom, umesto %2$s', 'cosypaw' ),
					Catalog::format_price( (int) $offer['total'] ),
					(string) $offer['now']
				)
			)
		);

		$note = sprintf(
			'<p class="cosypaw-fill__note">%s</p>',
			esc_html(
				sprintf(
					/* translators: %s: towel names, e.g. "Žirafa, Kapibara, Panda". */
					__( 'Dodajemo najprodavanije: %s. Dostava je onda besplatna.', 'cosypaw' ),
					implode( ', ', (array) $offer['names'] )
				)
			)
		);

		if ( ! $form ) {
			return '<div class="cosypaw-fill">' . $button . $note . '</div>';
		}

		return sprintf(
			'<form class="cosypaw-fill" method="post" action="%1$s">%2$s%3$s%4$s</form>',
			esc_url( function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/' ) ),
			wp_nonce_field( self::FILL_FIELD, self::FILL_FIELD . '_nonce', false, false ),
			$button,
			$note
		);
	}

	/**
	 * Print the total with delivery above the checkout's button.
	 *
	 * @return void
	 */
	public function checkout_total_line(): void {
		echo $this->total_with_delivery(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- total_with_delivery() escapes every part it interpolates.
	}

	/**
	 * "Ukupno sa dostavom": the order plus the courier's postage, or the
	 * order alone where delivery is free.
	 *
	 * The order is the mini cart's number (contents plus fees, so the package
	 * saving is in it); the postage is the range CheckoutSetup quotes. Empty
	 * where neither free delivery nor a postage price can be stated.
	 *
	 * @return string
	 */
	public function total_with_delivery(): string {
		$cart = $this->cart();

		if ( null === $cart || $cart->is_empty() ) {
			return '';
		}

		$total    = (int) round( (float) $cart->get_cart_contents_total() + (float) $cart->get_fee_total() );
		$shipping = $this->free_shipping();
		$range    = class_exists( CheckoutSetup::class ) ? CheckoutSetup::courier_cost() : array();

		if ( null !== $shipping && 'earned' === $shipping['state'] ) {
			$value = Catalog::format_price( $total );
			$note  = __( 'Dostava je besplatna.', 'cosypaw' );
		} elseif ( $range ) {
			$value = self::price_range( $total + $range[0], $total + $range[1] );
			$note  = __( 'Poštarinu plaćate kuriru pri preuzimanju.', 'cosypaw' );
		} else {
			return '';
		}

		return sprintf(
			'<p class="cosypaw-pay-total"><span class="cosypaw-pay-total__label">%1$s</span> <strong class="cosypaw-pay-total__value">%2$s</strong> <small class="cosypaw-pay-total__note">%3$s</small></p>',
			esc_html__( 'Ukupno sa dostavom', 'cosypaw' ),
			esc_html( $value ),
			esc_html( $note )
		);
	}

	/**
	 * Two amounts as one price, "1.990–2.190 RSD"; one where they agree.
	 *
	 * @param int $low  Lower amount.
	 * @param int $high Higher amount.
	 * @return string
	 */
	public static function price_range( int $low, int $high ): string {
		return $low === $high
			? Catalog::format_price( $low )
			: number_format( $low, 0, ',', '.' ) . '–' . Catalog::format_price( $high );
	}

	/**
	 * "The next towel is free", as a row of the cart totals table.
	 *
	 * Printed only where the marginal price really is zero — BundlePricing
	 * answers that off the same plan the fee is booked from, so the row cannot
	 * promise a towel the cart then charges for. Everything else the next towel
	 * might be (cheap, full price) stays in the panel below: this row exists to
	 * be read without being read, and a price on it would defeat that.
	 *
	 * @return void
	 */
	public function cart_free_towel_row(): void {
		$towel = $this->next_towel();

		if ( null === $towel || $towel['price'] > 0 ) {
			return;
		}

		printf(
			'<tr class="cosypaw-note-row cosypaw-free-row">' .
				'<th>%1$s</th>' .
				'<td data-title="%1$s"><strong>%2$s</strong><small>%3$s</small></td>' .
			'</tr>',
			esc_html__( 'Sledeći peškir', 'cosypaw' ),
			esc_html__( 'Besplatno', 'cosypaw' ),
			esc_html__( 'Dodaj još jedan, ukupna cena ostaje ista.', 'cosypaw' )
		);
	}

	/**
	 * The free-delivery verdict, as a row of the cart totals table.
	 *
	 * States what the threshold is measured on rather than only how far off it
	 * is, because those are two different numbers whenever a package saving is
	 * booked — see qualifying_total(). Silent where free_shipping() cannot
	 * establish an answer: an unresolved threshold is no row at all, never a
	 * guess printed next to the money.
	 *
	 * @return void
	 */
	public function cart_shipping_row(): void {
		$shipping = $this->free_shipping();

		if ( null === $shipping ) {
			return;
		}

		$label   = __( 'Besplatna dostava', 'cosypaw' );
		$postage = $this->postage();

		if ( 'earned' === $shipping['state'] ) {
			$value = __( 'Ostvarena', 'cosypaw' );

			// Nothing left to explain about the threshold — it is measured on
			// what the cart is worth after its package saving, which is the
			// number the row below this one already prints. What is left is
			// the size of the win, where the shop can quote it.
			$notes = array(
				'' === $postage ? '' : sprintf(
					/* translators: %s: courier price range, e.g. "500–700 RSD". */
					__( 'Ne plaćaš poštarinu od %s.', 'cosypaw' ),
					$postage
				),
			);
		} else {
			$value = sprintf(
				/* translators: %s: formatted amount still to spend, e.g. "320 RSD". */
				__( 'Još %s', 'cosypaw' ),
				Catalog::format_price( (int) $shipping['gap'] )
			);

			// One more towel closes it: say so, because that is an instruction
			// the shopper can act on. Further out it stays an amount, which is
			// the only honest thing to promise about a basket this module
			// cannot see the shape of.
			$notes = array(
				$shipping['unit'] > 0 && $shipping['gap'] <= $shipping['unit']
					? sprintf(
						/* translators: %s: formatted free-delivery threshold, e.g. "2.000 RSD". */
						__( 'Dodaj još jedan peškir i pređeš %s, pa je dostava na nama.', 'cosypaw' ),
						Catalog::format_price( (int) $shipping['min'] )
					)
					: sprintf(
						/* translators: %s: formatted free-delivery threshold, e.g. "2.000 RSD". */
						__( 'Dostava je besplatna za porudžbine od %s.', 'cosypaw' ),
						Catalog::format_price( (int) $shipping['min'] )
					),
				// The threshold alone is a number with nothing on the other
				// side of it. The courier's price is the reason a fourth towel
				// is cheaper than it looks.
				'' === $postage ? '' : sprintf(
					/* translators: %s: courier price range, e.g. "500–700 RSD". */
					__( 'Ispod toga poštarinu plaćaš kuriru, %s.', 'cosypaw' ),
					$postage
				),
			);
		}

		$small = '';
		foreach ( array_filter( $notes ) as $note ) {
			$small .= '<small>' . esc_html( $note ) . '</small>';
		}

		printf(
			'<tr class="cosypaw-note-row cosypaw-ship-row cosypaw-ship-row--%1$s">' .
				'<th>%2$s</th>' .
				'<td data-title="%2$s"><strong>%3$s</strong>%4$s</td>' .
			'</tr>',
			esc_attr( (string) $shipping['state'] ),
			esc_html( $label ),
			esc_html( $value ),
			$small // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
		);
	}

	/**
	 * The catalogue as a strip under an empty cart.
	 *
	 * The same strip the filled cart carries beside its totals, with nothing in
	 * the cart to subtract from it — so here it is the whole sellable range.
	 * Runs on every page's content, so it checks the one it belongs on: the
	 * cart page itself, in the main query, with an empty cart.
	 *
	 * @param string $content Post content, cart shortcode already expanded.
	 * @return string
	 */
	public function append_empty_cart_picks( $content ): string {
		$content = (string) $content;
		$cart    = $this->cart();

		if ( ! function_exists( 'is_cart' ) || ! is_cart() || ! is_main_query() || ! in_the_loop() ) {
			return $content;
		}

		if ( null === $cart || ! $cart->is_empty() ) {
			return $content;
		}

		// A shop with nothing sellable in it gets no heading over an empty rail.
		if ( ! $this->motifs() ) {
			return $content;
		}

		ob_start();

		echo '<div class="cosypaw-upsell cosypaw-upsell--empty" data-upsell-panel>';

		printf(
			'<span class="cosypaw-upsell__title">%s</span>',
			esc_html__( 'Možda vam se svidi', 'cosypaw' )
		);

		$this->motif_slider( self::STAY_CART, $this->offer_motifs() );

		echo '</div>';

		return $content . (string) ob_get_clean();
	}

	/**
	 * The cart panel: how far to free delivery, and what one more towel costs.
	 *
	 * @return void
	 */
	public function cart_panel(): void {
		$this->panel( self::STAY_CART, true );
	}

	/**
	 * The same offer at the top of the checkout, without the progress bar.
	 *
	 * @return void
	 */
	public function checkout_panel(): void {
		$this->panel( self::STAY_CHECKOUT, false );
	}

	/**
	 * The checkout strip, as an order-review fragment.
	 *
	 * The slot is printed even when it is empty, so the key always has an
	 * element on the page to replace.
	 *
	 * @param mixed $fragments Fragments (selector => HTML).
	 * @return array<string,string>
	 */
	public function checkout_fragment( $fragments ): array {
		$fragments = is_array( $fragments ) ? $fragments : array();

		ob_start();
		$this->checkout_panel();
		$fragments['div[data-upsell-panel]'] = (string) ob_get_clean();

		return $fragments;
	}

	/**
	 * The slot the offer lives in — printed even when there is no offer.
	 *
	 * WooCommerce's cart script answers an AJAX remove or quantity change by
	 * replacing exactly two nodes of the re-rendered page: the cart form and
	 * `.cart_totals` (see update_wc_div() in cart.js). Everything else in the
	 * collaterals, this offer included, keeps whatever it said before the
	 * change — so a cart that dropped from four towels back to three kept the
	 * silence a whole package had earned. CartUpsell re-renders this slot from the
	 * same response WooCommerce is already holding, which needs the slot to be
	 * on the page in both states: it is the anchor an offer comes back into.
	 *
	 * Left empty it is an unstyled, marginless div — a grid cell holding the
	 * totals in their column, and nothing at all to look at.
	 *
	 * @param string $stay Which page an add-to-cart from here returns to.
	 * @param bool   $bar  Whether to draw the free-delivery progress bar.
	 * @return void
	 */
	private function panel( string $stay, bool $bar ): void {
		// No whitespace inside the wrapper: the CSS that collapses the empty
		// slot on a phone matches :empty, which a stray newline would defeat.
		echo '<div class="cosypaw-upsell-slot" data-upsell-panel>';
		$this->offer( $stay, $bar );
		echo '</div>';
	}

	/**
	 * Render the offer itself, where there is one to make.
	 *
	 * @param string $stay Which page an add-to-cart from here returns to.
	 * @param bool   $bar  Whether to draw the free-delivery progress bar.
	 * @return void
	 */
	private function offer( string $stay, bool $bar ): void {
		// On the cart page, while one tap can still win free delivery, that tap
		// is the whole offer: the row of single towels it replaces was all
		// arrows and no adds. The checkout keeps its strip, whose tiles add
		// over AJAX without leaving the form.
		$fill = self::STAY_CART === $stay ? $this->fill_offer() : null;

		if ( null !== $fill ) {
			printf(
				'<div class="cosypaw-upsell cosypaw-upsell--fill"><span class="cosypaw-upsell__title">%1$s</span>%2$s</div>',
				esc_html__( 'Besplatna dostava je blizu', 'cosypaw' ),
				self::fill_button( $fill, true ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fill_button() escapes every part it interpolates.
			);

			return;
		}

		$towel    = $this->next_towel();
		$shipping = $this->free_shipping();
		$picks    = $this->offer_motifs();
		$gap      = null !== $shipping && 'gap' === $shipping['state'];
		$earned   = null !== $shipping && 'earned' === $shipping['state'];

		// Nothing to say and nothing to show: every towel is already in the
		// cart, at a package optimum, with delivery settled.
		if ( null === $towel && ! $gap && ! $picks ) {
			return;
		}

		// One towel away from free delivery is a single sentence, not two
		// competing ones — see towel_line(). Not where the towel is free: that
		// line is already carrying the better news, and folding the delivery
		// into it would cost the shopper the progress bar as well.
		$closes = null !== $towel && $towel['price'] > 0
			&& $gap
			&& $shipping['gap'] <= $shipping['unit'];

		// The strip stays once delivery is won and the package is whole. That
		// cart used to get no box at all, on the theory that it had nothing
		// left to be talked into — but it is the buyer with the most reason to
		// add a towel: whatever they add now arrives on a delivery already paid
		// for. The heading says so instead of the price argument it can no
		// longer make.
		if ( null !== $towel || $gap ) {
			$title = __( 'Još malo, pa povoljnije', 'cosypaw' );
		} elseif ( $earned ) {
			$title = __( 'Dostava je na nama', 'cosypaw' );
		} else {
			$title = __( 'Možda vam se svidi', 'cosypaw' );
		}

		echo '<div class="cosypaw-upsell">';

		printf( '<span class="cosypaw-upsell__title">%s</span>', esc_html( $title ) );

		if ( null !== $towel ) {
			$this->towel_line( $towel, $closes );
		}

		if ( $gap && ! $closes ) {
			$this->shipping_line( $shipping, $bar );
		} elseif ( $earned ) {
			printf(
				'<p class="cosypaw-upsell__ship cosypaw-upsell__ship--earned">%s</p>',
				esc_html__( 'Imaš besplatnu dostavu. Sve što dodaš stiže bez poštarine.', 'cosypaw' )
			);
		}

		$this->motif_slider( $stay, $picks );

		echo '</div>';
	}

	/**
	 * The "one more towel" line: what the next towel costs and what it saves.
	 *
	 * A free towel is stated as free rather than as "0 RSD" — which is the whole
	 * offer in one sentence, on the one cart where nobody has to be talked into
	 * anything. The totals table says it again on its own row; this is the same
	 * fact where the towels are, so neither screenful has to be read to find it.
	 *
	 * @param array{price:int,saving:int} $towel  Marginal towel.
	 * @param bool                        $closes Whether it also wins free delivery.
	 * @return void
	 */
	private function towel_line( array $towel, bool $closes ): void {
		$price = Catalog::format_price( $towel['price'] );

		if ( $towel['price'] < 1 ) {
			$copy = __( 'Još jedan peškir je besplatan, ukupna cena se ne menja.', 'cosypaw' );
		} elseif ( $closes ) {
			/* translators: %s: formatted price of one more towel, e.g. "490 RSD". */
			$copy = sprintf( __( 'Još jedan peškir košta %s, a dostava je onda na nama.', 'cosypaw' ), $price );
		} else {
			$copy = sprintf(
				/* translators: 1: formatted price of one more towel, 2: formatted saving against the single price. */
				__( 'Još jedan peškir košta %1$s umesto pune cene, pa uštediš %2$s.', 'cosypaw' ),
				$price,
				Catalog::format_price( $towel['saving'] )
			);
		}

		printf( '<p class="cosypaw-upsell__copy">%s</p>', esc_html( $copy ) );
	}

	/**
	 * The catalogue, as a strip that adds a towel on click.
	 *
	 * The offer used to be a button for one more of whatever was already in the
	 * cart, which is the one towel the buyer has already chosen — a second copy
	 * of it is the least interesting thing on sale. The strip lists the motifs
	 * the cart does *not* have, so the marginal price above is spent on a towel
	 * they have not seen up close yet.
	 *
	 * Each tile is a plain add-to-cart link: WooCommerce's AJAX add does not
	 * redraw the cart table, so on this page a reload is the honest answer to
	 * the click, and the link carries the page it was clicked from back with it.
	 *
	 * @param string                         $stay  Which page an add-to-cart from here returns to.
	 * @param array<int,array<string,mixed>> $offer Motifs to list; see offer_motifs().
	 * @return void
	 */
	private function motif_slider( string $stay, array $offer ): void {
		// A cart holding one of everything is not owed an empty rail; the
		// catalogue itself is then the offer.
		if ( ! $offer ) {
			return;
		}

		echo '<div class="cosypaw-upsell__slider" data-upsell-slider>';

		// Hidden until the script measures an overflow: without one they are
		// two buttons that scroll nothing, and without script they never work.
		printf(
			'<button type="button" class="cosypaw-upsell__nav cosypaw-upsell__nav--prev" data-upsell-prev aria-label="%s" hidden>%s</button>',
			esc_attr__( 'Prethodni peškiri', 'cosypaw' ),
			$this->chevron( true ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static markup.
		);

		echo '<ul class="cosypaw-upsell__track" data-upsell-track>';

		foreach ( $offer as $product_id => $motif ) {
			printf(
				'<li class="cosypaw-upsell__slide">' .
					'<a class="cosypaw-upsell__pick" href="%1$s" rel="nofollow">' .
						'<img class="cosypaw-upsell__img" src="%2$s" width="192" height="192" alt="" loading="lazy" decoding="async">' .
						'<span class="cosypaw-upsell__name">%3$s</span>' .
						'<span class="cosypaw-upsell__price">%4$s</span>' .
						'<span class="cosypaw-upsell__add">%5$s</span>' .
					'</a>' .
				'</li>',
				esc_url( $this->add_url( $product_id, $stay ) ),
				esc_url( (string) ( $motif['image_th'] ?? $motif['image_sm'] ?? '' ) ),
				esc_html( (string) ( $motif['name'] ?? '' ) ),
				esc_html( Catalog::format_price( (int) ( $motif['price'] ?? 0 ) ) ),
				esc_html__( 'Dodaj', 'cosypaw' )
			);
		}

		echo '</ul>';

		printf(
			'<button type="button" class="cosypaw-upsell__nav cosypaw-upsell__nav--next" data-upsell-next aria-label="%s" hidden>%s</button>',
			esc_attr__( 'Sledeći peškiri', 'cosypaw' ),
			$this->chevron( false ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static markup.
		);

		echo '</div>';
	}

	/**
	 * A nav chevron.
	 *
	 * @param bool $back Whether it points back.
	 * @return string
	 */
	private function chevron( bool $back ): string {
		return sprintf(
			'<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="%s"/></svg>',
			$back ? 'm15 6-6 6 6 6' : 'm9 6 6 6-6 6'
		);
	}

	/**
	 * What the mini cart offers: the next towel's price, where delivery
	 * stands, the courier's price, and the first few motifs not in the cart.
	 *
	 * The same answers the cart page's strip gives, so the two cannot quote
	 * different prices for the same next towel.
	 *
	 * @param int $limit How many motifs.
	 * @return array{towel:array{price:int,saving:int}|null,shipping:array<string,int|string>|null,postage:string,motifs:array<int,array<string,mixed>>,unit:int,fill:array<string,mixed>|null}
	 */
	public function drawer_offer( int $limit ): array {
		return array(
			'towel'    => $this->next_towel(),
			'shipping' => $this->free_shipping(),
			'postage'  => $this->postage(),
			'motifs'   => array_slice( $this->offer_motifs(), 0, max( 0, $limit ), true ),
			'unit'     => $this->unit_price(),
			'fill'     => $this->fill_offer(),
		);
	}

	/**
	 * Whether a product is one of the motifs on sale — the only products the
	 * mini cart's "Dodaj" will add.
	 *
	 * @param int $product_id Product id.
	 * @return bool
	 */
	public function offers( int $product_id ): bool {
		return isset( $this->motifs()[ $product_id ] );
	}

	/**
	 * The motifs the strip offers: the catalogue less what the cart holds.
	 *
	 * Anything taken out of the cart this session leads the strip. Removing a
	 * towel is often a second thought rather than a no, and the strip is the
	 * one place left on the page where it can be put back with a click — at
	 * the end of a twenty-tile rail it would be as good as gone.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	private function offer_motifs(): array {
		$in_cart = $this->cart_motif_ids();
		$offer   = array();

		foreach ( $this->motifs() as $product_id => $motif ) {
			if ( ! in_array( $product_id, $in_cart, true ) ) {
				$offer[ $product_id ] = $motif;
			}
		}

		$back = array();

		foreach ( $this->removed_motif_ids() as $product_id ) {
			if ( isset( $offer[ $product_id ] ) ) {
				$back[ $product_id ] = $offer[ $product_id ];
			}
		}

		// Array union keeps the left side's order and adds only the keys it
		// lacks, so the removed towels come first and appear once.
		return $back + $offer;
	}

	/**
	 * Motifs removed from the cart this session, most recent first.
	 *
	 * @return int[]
	 */
	private function removed_motif_ids(): array {
		$cart = $this->cart();

		if ( null === $cart || ! is_callable( array( $cart, 'get_removed_cart_contents' ) ) ) {
			return array();
		}

		$ids = array();

		foreach ( array_reverse( (array) $cart->get_removed_cart_contents() ) as $item ) {
			$product_id = (int) ( $item['product_id'] ?? 0 );

			if ( $product_id > 0 && ! in_array( $product_id, $ids, true ) ) {
				$ids[] = $product_id;
			}
		}

		return $ids;
	}

	/**
	 * How far the cart is from free delivery, and on the cart, a bar.
	 *
	 * @param array{state:string,gap:int,min:int,pct:int,unit:int} $shipping Threshold state.
	 * @param bool                                                 $bar      Whether to draw the progress bar.
	 * @return void
	 */
	private function shipping_line( array $shipping, bool $bar ): void {
		$postage = $this->postage();
		$gap     = Catalog::format_price( $shipping['gap'] );

		printf(
			'<p class="cosypaw-upsell__ship">%s</p>',
			esc_html(
				'' === $postage
					? sprintf(
						/* translators: %s: formatted amount still to spend, e.g. "400 RSD". */
						__( 'Još %s do besplatne dostave', 'cosypaw' ),
						$gap
					)
					: sprintf(
						/* translators: 1: formatted amount still to spend, 2: courier price range, e.g. "500–700 RSD". */
						__( 'Još %1$s do besplatne dostave, umesto %2$s poštarine kuriru', 'cosypaw' ),
						$gap,
						$postage
					)
			)
		);

		if ( ! $bar ) {
			return;
		}

		// aria-hidden: the sentence above is the accessible version of this,
		// and a progress element would otherwise announce the same fact twice.
		printf(
			'<span class="cosypaw-upsell__bar" aria-hidden="true"><span class="cosypaw-upsell__bar-fill" style="width:%d%%"></span></span>',
			(int) $shipping['pct']
		);
	}

	/**
	 * Motifs to look at now that the order is placed.
	 *
	 * Post-purchase, so nothing here is a discount or a countdown: the order is
	 * done and re-opening the sale would only unsettle it. It is the rest of
	 * the range, minus what was just bought, for the buyer who is still curious.
	 *
	 * @param mixed $order_id Order id, as WooCommerce passes it.
	 * @return void
	 */
	public function thankyou_picks( $order_id = 0 ): void {
		$order = function_exists( 'wc_get_order' ) ? wc_get_order( (int) $order_id ) : null;

		if ( ! $order || ! is_callable( array( $order, 'get_items' ) ) ) {
			return;
		}

		// The same template renders a failed or unpaid order, where the page is
		// asking for payment rather than confirming anything. Offering more
		// towels over the top of that would be answering the wrong question.
		$status = is_callable( array( $order, 'get_status' ) ) ? (string) $order->get_status() : '';

		if ( in_array( $status, array( 'failed', 'cancelled', 'pending' ), true ) ) {
			return;
		}

		$bought = array();
		foreach ( (array) $order->get_items() as $item ) {
			if ( is_callable( array( $item, 'get_product_id' ) ) ) {
				$bought[] = (int) $item->get_product_id();
			}
		}

		$picks = array();
		foreach ( $this->motifs() as $product_id => $motif ) {
			if ( in_array( $product_id, $bought, true ) ) {
				continue;
			}

			$picks[] = $motif;

			if ( count( $picks ) >= self::PICKS ) {
				break;
			}
		}

		if ( ! $picks ) {
			return;
		}

		echo '<section class="cosypaw-picks">';
		printf(
			'<h2 class="cosypaw-picks__title">%s</h2>',
			esc_html__( 'Ostatak družine te čeka', 'cosypaw' )
		);

		echo '<div class="cosypaw-picks__grid">';

		foreach ( $picks as $motif ) {
			$link = (string) ( $motif['permalink'] ?? '' );

			if ( '' === $link ) {
				continue;
			}

			printf(
				'<a class="cosypaw-picks__card" href="%1$s">' .
					'<img class="cosypaw-picks__img" src="%2$s" width="360" height="360" alt="" loading="lazy" decoding="async">' .
					'<span class="cosypaw-picks__name">%3$s</span>' .
					'<span class="cosypaw-picks__price">%4$s</span>' .
				'</a>',
				esc_url( $link ),
				esc_url( (string) ( $motif['image_sm'] ?? '' ) ),
				esc_html( (string) ( $motif['name'] ?? '' ) ),
				esc_html( Catalog::format_price( (int) ( $motif['price'] ?? 0 ) ) )
			);
		}

		echo '</div></section>';
	}

	/**
	 * What one more towel costs.
	 *
	 * @return array{price:int,saving:int}|null
	 */
	private function next_towel(): ?array {
		$cart = $this->cart();

		if ( null === $cart ) {
			return null;
		}

		$step = $this->pricing->next_step( $this->pricing->cart_towels( $cart ) );

		if ( null === $step ) {
			return null;
		}

		return array(
			'price'  => (int) $step['price'],
			'saving' => (int) $step['saving'],
		);
	}

	/**
	 * The motifs the cart already holds.
	 *
	 * What the strip leaves out. A package counts for none of them: its motifs
	 * are item data rather than products, and the package a buyer assembled
	 * says nothing about which single towels they have seen.
	 *
	 * @return int[]
	 */
	private function cart_motif_ids(): array {
		$cart = $this->cart();

		if ( null === $cart ) {
			return array();
		}

		$motifs = $this->motifs();
		$found  = array();

		foreach ( $cart->get_cart() as $item ) {
			$product_id = (int) ( $item['product_id'] ?? 0 );

			if ( isset( $motifs[ $product_id ] ) ) {
				$found[] = $product_id;
			}
		}

		return $found;
	}

	/**
	 * Where the cart stands against the free-delivery threshold.
	 *
	 * Read off the shipping zone that will actually price this order, in the
	 * same terms WC_Shipping_Free_Shipping compares — the displayed subtotal
	 * less discounts. The bundle saving is booked as a *fee* and is therefore
	 * not in that number, which is correct: WooCommerce will not count it
	 * either when it decides whether delivery is free.
	 *
	 * Returns null wherever the answer cannot be established — no shipping
	 * needed, no free-delivery method anywhere in the shop, an unreadable cart
	 * — so a missing threshold is silence rather than a guess.
	 *
	 * @return array{state:string,gap:int,min:int,pct:int,unit:int,total:int}|null
	 */
	private function free_shipping(): ?array {
		$cart = $this->cart();

		if ( null === $cart || ! is_callable( array( $cart, 'needs_shipping' ) ) || ! $cart->needs_shipping() ) {
			return null;
		}

		if ( ! class_exists( '\WC_Shipping_Zones' ) || ! is_callable( array( $cart, 'get_displayed_subtotal' ) ) ) {
			return null;
		}

		$min      = 0.0;
		$offered  = false;
		$packages = is_callable( array( WC(), 'shipping' ) ) ? (array) WC()->shipping()->get_packages() : array();

		foreach ( $packages as $package ) {
			foreach ( (array) ( $package['rates'] ?? array() ) as $rate ) {
				// Free delivery already on the table for this basket. Whatever
				// the zone says the bar is, this cart is past it.
				if ( is_callable( array( $rate, 'get_method_id' ) ) && 'free_shipping' === $rate->get_method_id() ) {
					$offered = true;
					break 2;
				}
			}

			$zone = \WC_Shipping_Zones::get_zone_matching_package( $package );

			if ( ! $zone || ! is_callable( array( $zone, 'get_shipping_methods' ) ) ) {
				continue;
			}

			$min = $this->lowest_free_shipping_min( (array) $zone->get_shipping_methods( true ), $min );
		}

		// The cart page usually has no rated package at all: WC_Cart::show_shipping()
		// refuses to calculate one until a shipping country is known, and until
		// then get_packages() is empty. Reading the bar off a rate was therefore
		// silence on the one screen where the offer decides a sale — a cart
		// holding one package said nothing about what another towel would win.
		// The zones are readable without an address, so the bar comes from the
		// shop's own configuration when no rate has been asked for yet.
		if ( $min <= 0.0 ) {
			$min = $this->configured_threshold();
		}

		$total = $this->qualifying_total( $cart );

		if ( $offered || ( $min > 0.0 && $total >= $min ) ) {
			return array(
				'state' => 'earned',
				'gap'   => 0,
				'min'   => (int) round( $min ),
				'pct'   => 100,
				'unit'  => 0,
				'total' => (int) round( $total ),
			);
		}

		if ( $min <= 0.0 ) {
			return null;
		}

		return array(
			'state' => 'gap',
			'gap'   => (int) ceil( $min - $total ),
			'min'   => (int) round( $min ),
			'pct'   => (int) max( 0, min( 100, round( $total / $min * 100 ) ) ),
			'unit'  => $this->unit_price(),
			'total' => (int) round( $total ),
		);
	}

	/**
	 * The lowest free-delivery bar among a zone's shipping methods.
	 *
	 * @param array<int,object> $methods Shipping methods attached to a zone.
	 * @param float             $min     Lowest bar found so far; 0 for none.
	 * @return float
	 */
	private function lowest_free_shipping_min( array $methods, float $min ): float {
		foreach ( $methods as $method ) {
			if ( 'free_shipping' !== ( $method->id ?? '' ) ) {
				continue;
			}

			// get_zones() hands back the disabled methods too, so a bar the
			// shop has switched off must not be quoted as one it will honour.
			if ( is_callable( array( $method, 'is_enabled' ) ) && ! $method->is_enabled() ) {
				continue;
			}

			// 'both' also wants a coupon, so spending alone cannot promise
			// anything; 'either' and 'min_amount' are won at the till.
			if ( ! in_array( (string) ( $method->requires ?? '' ), array( 'min_amount', 'either' ), true ) ) {
				continue;
			}

			$amount = (float) ( $method->min_amount ?? 0 );

			if ( $amount > 0.0 && ( $min <= 0.0 || $amount < $min ) ) {
				$min = $amount;
			}
		}

		return $min;
	}

	/**
	 * The lowest free-delivery bar configured anywhere in the shop.
	 *
	 * Read off the zones rather than from the theme's own constant: the shop
	 * can edit the amount in wp-admin, and quoting a number nothing enforces is
	 * the failure this module exists to avoid. Zone 0 — "rest of the world" —
	 * is asked for separately because get_zones() never returns it.
	 *
	 * @return float Threshold, or 0 when the shop offers no free delivery.
	 */
	private function configured_threshold(): float {
		if ( ! is_callable( array( '\WC_Shipping_Zones', 'get_zones' ) ) ) {
			return 0.0;
		}

		$min = 0.0;

		foreach ( (array) \WC_Shipping_Zones::get_zones() as $zone ) {
			$min = $this->lowest_free_shipping_min( (array) ( $zone['shipping_methods'] ?? array() ), $min );
		}

		if ( is_callable( array( '\WC_Shipping_Zones', 'get_zone' ) ) ) {
			$rest = \WC_Shipping_Zones::get_zone( 0 );

			if ( $rest && is_callable( array( $rest, 'get_shipping_methods' ) ) ) {
				$min = $this->lowest_free_shipping_min( (array) $rest->get_shipping_methods( true ), $min );
			}
		}

		return $min;
	}

	/**
	 * The number the free-delivery threshold is actually measured against.
	 *
	 * BundlePricing owns it: line items, less coupons, less the package saving.
	 * WooCommerce on its own would not subtract that saving — it is booked as a
	 * fee, and WC_Shipping_Free_Shipping::is_available() reads only the items
	 * and the coupons — which is why BundlePricing withdraws the free rate from
	 * a cart that clears the bar on the items alone. This row and that rate
	 * therefore read one number, and cannot disagree about the same cart.
	 *
	 * @param \WC_Cart $cart Cart being measured.
	 * @return float
	 */
	private function qualifying_total( $cart ): float {
		if ( ! is_callable( array( $cart, 'get_displayed_subtotal' ) ) ) {
			return 0.0;
		}

		return $this->pricing->payable_total( $cart );
	}

	/**
	 * What a single towel adds to the subtotal the threshold is measured on.
	 *
	 * The catalogue's cheapest motif, because that is the least a towel can
	 * add — quoting the dearest would claim free delivery one towel too early.
	 *
	 * @return int
	 */
	private function unit_price(): int {
		$prices = array();

		foreach ( $this->motifs() as $motif ) {
			$price = (int) ( $motif['price'] ?? 0 );

			if ( $price > 0 ) {
				$prices[] = $price;
			}
		}

		return $prices ? (int) min( $prices ) : Catalog::UNIT_PRICE;
	}

	/**
	 * What the courier charges below the threshold, as "500–700 RSD".
	 *
	 * @return string Empty where the shop quotes no price.
	 */
	private function postage(): string {
		$range = class_exists( CheckoutSetup::class ) ? CheckoutSetup::courier_cost() : array();

		if ( ! $range ) {
			return '';
		}

		return self::price_range( $range[0], $range[1] );
	}

	/**
	 * Add-to-cart URL that comes back to the page it was clicked from.
	 *
	 * @param int    $product_id Product to add.
	 * @param string $stay       Allowlisted page name; see STAY_PARAM.
	 * @return string
	 */
	private function add_url( int $product_id, string $stay ): string {
		$base = self::STAY_CHECKOUT === $stay && function_exists( 'wc_get_checkout_url' )
			? (string) wc_get_checkout_url()
			: (string) ( function_exists( 'wc_get_cart_url' ) ? wc_get_cart_url() : home_url( '/' ) );

		$args = array( 'add-to-cart' => $product_id );

		// The penguin's link names its colour: WooCommerce refuses the bare
		// parent. CheckoutUpsell.js posts the variation id for the same reason.
		$colour = $this->motif_variation( $product_id );

		if ( null !== $colour ) {
			$args['variation_id']                                = $colour['variation_id'];
			$args[ 'attribute_' . PenguinColours::ATTRIBUTE_KEY ] = $colour['value'];
		}

		$args[ self::STAY_PARAM ] = $stay;

		return add_query_arg( $args, $base );
	}

	/**
	 * Sellable motifs, keyed by product id.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	private function motifs(): array {
		if ( null !== $this->motifs ) {
			return $this->motifs;
		}

		$motifs = array();

		foreach ( $this->catalog->products() as $motif ) {
			$product_id = (int) ( $motif['product_id'] ?? 0 );

			// Rows carry no 'available' key at all until WooCommerce injects
			// one; a retired motif carries it as false and must not be offered,
			// and neither must one that is sold out.
			if ( $product_id < 1 || ! Storefront::sellable( $motif ) ) {
				continue;
			}

			// The penguin goes in by a colour: without one on sale it cannot
			// be added, so nothing offers it.
			if ( PenguinColours::MOTIF === ( $motif['id'] ?? '' ) && null === $this->motif_colour( $motif ) ) {
				continue;
			}

			$motifs[ $product_id ] = $motif;
		}

		$this->motifs = $motifs;

		return $this->motifs;
	}

	/**
	 * The session cart, where there is one.
	 *
	 * @return \WC_Cart|null
	 */
	private function cart(): ?\WC_Cart {
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			return null;
		}

		return WC()->cart instanceof \WC_Cart ? WC()->cart : null;
	}
}
