<?php
/**
 * Unit tests for the cart / checkout / thank-you package offer.
 *
 * @package CosyPaw\Tests
 */

declare(strict_types=1);

namespace Theme\Tests;

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;
use Theme\BundlePricing;
use Theme\Catalog;
use Theme\Upsell;

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}
if ( ! defined( 'HOUR_IN_SECONDS' ) ) {
	define( 'HOUR_IN_SECONDS', 3600 );
}

require_once __DIR__ . '/stubs.php';
require_once dirname( __DIR__ ) . '/inc/Stock.php';
require_once dirname( __DIR__ ) . '/inc/Catalog.php';
require_once dirname( __DIR__ ) . '/inc/ProductNames.php';
require_once dirname( __DIR__ ) . '/inc/WooCommerce.php';
require_once dirname( __DIR__ ) . '/inc/BundlePricing.php';
require_once dirname( __DIR__ ) . '/inc/CheckoutSetup.php';
require_once dirname( __DIR__ ) . '/inc/Storefront.php';
require_once dirname( __DIR__ ) . '/inc/PenguinColours.php';
require_once dirname( __DIR__ ) . '/inc/Upsell.php';

final class UpsellTest extends TestCase {

	/**
	 * Live package prices, as the seeded shop charges them.
	 *
	 * @var array<string,int>
	 */
	private const LIVE_PRICES = array(
		'solo' => 790,
		'duo'  => 1490,
	);

	/**
	 * Product id of the first mapped motif (one towel).
	 *
	 * @var int
	 */
	private const MOTIF_ID = 501;

	/**
	 * Product id of the 2+1 package (three towels).
	 *
	 * @var int
	 */
	private const DUO_ID = 102;

	/**
	 * The cart the offer is rendered against.
	 *
	 * @var \WC_Cart
	 */
	private \WC_Cart $cart;

	/**
	 * Extra keys for a motif's catalogue row, by motif id: what other modules
	 * add through the same filter (the penguin's colours).
	 *
	 * @var array<string,array<string,mixed>>
	 */
	private array $row_extra = array();

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();

		// As the live shop has it: the penguin on sale in more than one colour.
		$this->row_extra = array(
			'pingvin' => array(
				'colours' => array(
					array( 'value' => 'Plava', 'variation_id' => 307 ),
					array( 'value' => 'Roze', 'variation_id' => 315 ),
				),
			),
		);

		Functions\stubs(
			array(
				'add_action'                => true,
				'add_filter'                => true,
				'is_admin'                  => false,
				'wp_doing_ajax'             => false,
				'esc_url'                   => static fn( $url ) => $url,
				'esc_url_raw'               => static fn( $url ) => $url,
				'esc_html'                  => static fn( $text ) => $text,
				'esc_attr'                  => static fn( $text ) => $text,
				'wp_kses_post'              => static fn( $html ) => $html,
				'__'                        => static fn( $text ) => $text,
				'esc_html__'                => static fn( $text ) => $text,
				'esc_attr__'                => static fn( $text ) => $text,
				'determine_locale'          => 'sr_RS',
				'get_post_meta'             => '',
				'get_post_status'           => 'publish',
				'wc_get_cart_url'           => 'http://example.test/korpa/',
				'wc_get_checkout_url'       => 'http://example.test/placanje/',
				'wc_get_page_permalink'     => 'http://example.test/prodavnica/',
				'home_url'                  => 'http://example.test/',
				'get_template_directory_uri' => 'http://example.test/theme',
			)
		);

		// The array form is the only one this module uses, and the pill's
		// single-argument stub cannot express it.
		Functions\when( 'add_query_arg' )->alias(
			static fn( $args, $url = '' ) => $url . '?' . http_build_query( (array) $args )
		);

		// BundlePricing counts a product as a towel only while the motif map
		// knows about it; without this a cart of three holds three of nothing.
		Functions\when( 'get_option' )->justReturn( array( 'zirafa' => self::MOTIF_ID ) );

		Functions\when( 'apply_filters' )->alias(
			function ( string $hook, $value = null ) {
				if ( 'cosypaw_catalog_packages' === $hook ) {
					$product_id = 100;
					foreach ( $value as &$package ) {
						$id                    = (string) $package['id'];
						$package['price']      = self::LIVE_PRICES[ $id ] ?? $package['price'];
						$package['per']        = (int) round( $package['price'] / (int) $package['qty'] );
						$package['product_id'] = ++$product_id;
					}
					unset( $package );

					return $value;
				}

				if ( 'cosypaw_catalog_products' === $hook ) {
					$product_id = 500;
					foreach ( $value as &$motif ) {
						++$product_id;
						$motif['product_id'] = $product_id;
						$motif['price']      = self::LIVE_PRICES['solo'];
						$motif['available']  = true;
						$motif['permalink']  = 'http://example.test/peskiric/' . $motif['id'] . '/';
						$motif               = array_merge( $motif, $this->row_extra[ $motif['id'] ] ?? array() );
					}
					unset( $motif );

					return $value;
				}

				// BundlePricing reads its towels-per-unit map through a filter.
				return $value;
			}
		);

		$this->cart = new \WC_Cart();

		// The theme calls WC()->cart; Brain\Monkey cannot stub a method chain,
		// so WC() returns a throwaway object carrying this test's cart. It has
		// no shipping() method, which is exactly the "cannot establish a
		// threshold" case: free_shipping() then stays silent.
		$holder = new \stdClass();
		Functions\when( 'WC' )->alias(
			function () use ( $holder ) {
				$holder->cart = $this->cart;

				return $holder;
			}
		);
	}

	protected function tearDown(): void {
		// Static, so it would otherwise survive into the next test and hand a
		// threshold to a case written to have none.
		\WC_Shipping_Zones::$zone = null;

		Monkey\tearDown();
		parent::tearDown();
	}

	/**
	 * Render the cart panel against a cart holding these lines.
	 *
	 * @param array<int,array{id:int,qty:int,price:int}> $lines Product id, quantity, unit price.
	 * @param int                                        $min   Free-delivery threshold to configure, or 0 for a shop with none.
	 * @return string
	 */
	private function panel( array $lines, int $min = 0 ): string {
		$contents = array();
		foreach ( $lines as $line ) {
			$contents[] = array(
				'product_id' => $line['id'],
				'quantity'   => $line['qty'],
				'data'       => new \WC_Product( 'Žirafa', (string) $line['price'], true, $line['id'] ),
			);
		}

		$this->cart = new \WC_Cart( $contents );

		$pricing = new BundlePricing( 'cosypaw', new Catalog() );
		$pricing->apply_bundle_discount( $this->cart );

		if ( $min > 0 ) {
			$method             = new \stdClass();
			$method->id         = 'free_shipping';
			$method->requires   = 'min_amount';
			$method->min_amount = $min;

			\WC_Shipping_Zones::$zone = new \WC_Shipping_Zone( array( $method ) );

			$shipping = new \WC_Mock_Shipping( array( array( 'rates' => array() ) ) );
			Functions\when( 'WC' )->alias( fn () => new \WC_Mock_WC( $this->cart, $shipping ) );
		}

		$upsell = new Upsell( 'cosypaw', $pricing, new Catalog() );

		ob_start();
		$upsell->cart_panel();

		return (string) ob_get_clean();
	}

	/**
	 * Render the free-delivery totals row against a cart holding these lines,
	 * with a shipping zone that grants free delivery over $min.
	 *
	 * @param array<int,array{id:int,qty:int,price:int}> $lines Product id, quantity, unit price.
	 * @param int                                        $min   Free-delivery threshold.
	 * @param bool                                       $rated Whether the free rate is already offered.
	 * @return string
	 */
	private function shipping_row( array $lines, int $min, bool $rated = false ): string {
		$contents = array();
		foreach ( $lines as $line ) {
			$contents[] = array(
				'product_id' => $line['id'],
				'quantity'   => $line['qty'],
				'data'       => new \WC_Product( 'Žirafa', (string) $line['price'], true, $line['id'] ),
			);
		}

		$this->cart = new \WC_Cart( $contents );

		$pricing = new BundlePricing( 'cosypaw', new Catalog() );
		$pricing->apply_bundle_discount( $this->cart );

		$method             = new \stdClass();
		$method->id         = 'free_shipping';
		$method->requires   = 'min_amount';
		$method->min_amount = $min;

		\WC_Shipping_Zones::$zone = new \WC_Shipping_Zone( array( $method ) );

		$rates    = $rated ? array( new \WC_Mock_Shipping_Rate( 'free_shipping' ) ) : array();
		$shipping = new \WC_Mock_Shipping( array( array( 'rates' => $rates ) ) );

		Functions\when( 'WC' )->alias( fn () => new \WC_Mock_WC( $this->cart, $shipping ) );

		$upsell = new Upsell( 'cosypaw', $pricing, new Catalog() );

		ob_start();
		$upsell->cart_shipping_row();

		return (string) ob_get_clean();
	}

	/**
	 * The row counts the package saving, because the shopper pays it.
	 *
	 * Three towels clicked one at a time are 2.370 in line items and 1.490 to
	 * pay — the package price, which is the whole point of the discount.
	 * Measuring the line items would hand free delivery to three loose towels
	 * and refuse it to the identical package bought as one, and the discount
	 * exists to make those two carts the same. So this is a gap of 510, not a
	 * win.
	 */
	public function test_the_row_counts_the_package_saving(): void {
		$markup = $this->shipping_row(
			array( array( 'id' => self::MOTIF_ID, 'qty' => 3, 'price' => self::LIVE_PRICES['solo'] ) ),
			2000
		);

		$this->assertStringContainsString( 'cosypaw-ship-row--gap', $markup );
		$this->assertStringContainsString( '510 RSD', $markup );
		$this->assertStringNotContainsString( 'Ostvarena', $markup );
	}

	/**
	 * Past the bar on what is actually payable, the row says so and stops
	 * explaining the threshold — there is no discrepancy left to reconcile.
	 * What it adds is what the win is worth.
	 */
	public function test_the_row_states_a_win_plainly(): void {
		$markup = $this->shipping_row(
			array( array( 'id' => self::MOTIF_ID, 'qty' => 3, 'price' => self::LIVE_PRICES['solo'] ) ),
			1400
		);

		$this->assertStringContainsString( 'cosypaw-ship-row--earned', $markup );
		$this->assertStringContainsString( 'Ostvarena', $markup );
		$this->assertStringContainsString( '<small>Ne plaćaš poštarinu od 500–700 RSD.</small>', $markup );
		$this->assertStringNotContainsString( 'besplatna za porudžbine od', $markup );
	}

	/**
	 * Short of the bar, the row prices what the bar saves: the courier's
	 * range, which is the reason a bigger order costs less than it looks.
	 */
	public function test_the_totals_row_quotes_the_postage(): void {
		$markup = $this->shipping_row(
			array( array( 'id' => self::MOTIF_ID, 'qty' => 1, 'price' => self::LIVE_PRICES['solo'] ) ),
			2000
		);

		$this->assertStringContainsString( 'Dostava je besplatna za porudžbine od 2.000 RSD.', $markup );
		$this->assertStringContainsString( '<small>Ispod toga poštarinu plaćaš kuriru, 500–700 RSD.</small>', $markup );
	}

	/**
	 * Short of the threshold, the row names the one thing that closes it. Two
	 * towels are 1.490 to pay — the package price, part-filled — against a
	 * 2.000 bar, and a towel covers the 510 difference, so the instruction is
	 * "add one" rather than an amount nobody can spend exactly.
	 */
	public function test_the_totals_row_asks_for_one_more_towel(): void {
		$markup = $this->shipping_row(
			array( array( 'id' => self::MOTIF_ID, 'qty' => 2, 'price' => self::LIVE_PRICES['solo'] ) ),
			2000
		);

		$this->assertStringContainsString( 'cosypaw-ship-row--gap', $markup );
		$this->assertStringContainsString( '510 RSD', $markup );
		$this->assertStringContainsString( 'Dodaj još jedan peškir', $markup );
	}

	/**
	 * A package of three in the cart: one button adds the three bestsellers
	 * it does not hold, which is what takes it to free delivery (five reach
	 * the bar, the sixth is free), instead of a row of single towels.
	 */
	public function test_the_cart_offers_three_more_for_free_delivery(): void {
		Functions\when( 'wp_nonce_field' )->justReturn( '<input type="hidden" name="cosypaw_fill_nonce" value="n">' );

		$html = $this->panel( array( array( 'id' => self::MOTIF_ID, 'qty' => 3, 'price' => 790 ) ), 2980 );

		$this->assertStringContainsString( '<span class="cosypaw-fill__main">Dodaj još 3</span>', $html );
		$this->assertStringContainsString( 'kuriru ukupno 2.980 RSD sa dostavom, umesto 1.990 do 2.190 RSD', $html );
		$this->assertStringContainsString( 'name="cosypaw_fill" value="1"', $html );
		$this->assertStringContainsString( 'method="post"', $html );
		// Žirafa is in the cart already; the next bestsellers come instead.
		$this->assertStringContainsString( 'Dodajemo najprodavanije: Kapibara, Pingvin, Koala.', $html );
		// The row of single towels and its arrows are gone.
		$this->assertStringNotContainsString( 'data-upsell-slider', $html );
	}

	public function test_four_towels_need_two_more(): void {
		Functions\when( 'wp_nonce_field' )->justReturn( '' );

		$html = $this->panel( array( array( 'id' => self::MOTIF_ID, 'qty' => 4, 'price' => 790 ) ), 2980 );

		$this->assertStringContainsString( 'Dodaj još 2', $html );
		$this->assertStringContainsString( 'kuriru ukupno 2.980 RSD sa dostavom, umesto 2.780 do 2.980 RSD', $html );
	}

	public function test_no_fill_once_delivery_is_free(): void {
		$html = $this->panel( array( array( 'id' => self::MOTIF_ID, 'qty' => 6, 'price' => 790 ) ), 2980 );

		$this->assertStringNotContainsString( 'cosypaw-fill', $html );
	}

	/**
	 * Above "Naručite", the amount the courier collects: the order plus the
	 * postage range below the bar, the order alone once delivery is free.
	 * The order's own "Ukupno" leaves the postage out.
	 *
	 * @param int $price Order value.
	 * @return string
	 */
	private function pay_total( int $price ): string {
		$this->cart = new \WC_Cart(
			array(
				array(
					'product_id' => self::MOTIF_ID,
					'quantity'   => 1,
					'data'       => new \WC_Product( '2+1 paket', (string) $price, true, self::MOTIF_ID ),
				),
			)
		);

		$method             = new \stdClass();
		$method->id         = 'free_shipping';
		$method->requires   = 'min_amount';
		$method->min_amount = 2980;

		\WC_Shipping_Zones::$zone = new \WC_Shipping_Zone( array( $method ) );

		$shipping = new \WC_Mock_Shipping( array() );
		Functions\when( 'WC' )->alias( fn () => new \WC_Mock_WC( $this->cart, $shipping ) );

		return ( new Upsell( 'cosypaw', new BundlePricing( 'cosypaw', new Catalog() ), new Catalog() ) )->total_with_delivery();
	}

	public function test_the_checkout_states_the_total_with_postage(): void {
		$html = $this->pay_total( 1490 );

		$this->assertStringContainsString( 'Ukupno sa dostavom', $html );
		$this->assertStringContainsString( '1.990–2.190 RSD', $html );
		$this->assertStringContainsString( 'Poštarinu plaćate kuriru', $html );
	}

	public function test_the_checkout_states_the_total_alone_once_delivery_is_free(): void {
		$html = $this->pay_total( 2980 );

		$this->assertStringContainsString( '2.980 RSD', $html );
		$this->assertStringNotContainsString( '–', $html );
		$this->assertStringContainsString( 'Dostava je besplatna.', $html );
	}

	/**
	 * The cart page has no rated shipping package until a country is known —
	 * WC_Cart::show_shipping() will not calculate one — so a cart holding a
	 * single package used to say nothing at all about free delivery, on the one
	 * screen where saying it is worth a sale. The zone is readable without an
	 * address, so the row still names the bar and what clears it.
	 */
	public function test_the_totals_row_speaks_before_shipping_is_rated(): void {
		$this->cart = new \WC_Cart(
			array(
				array(
					'product_id' => self::MOTIF_ID,
					'quantity'   => 1,
					'data'       => new \WC_Product( '2+1 paket', '1490', true, self::MOTIF_ID ),
				),
			)
		);

		$method             = new \stdClass();
		$method->id         = 'free_shipping';
		$method->requires   = 'min_amount';
		$method->min_amount = 2000;

		\WC_Shipping_Zones::$zone = new \WC_Shipping_Zone( array( $method ) );

		// No packages at all: exactly what get_packages() returns on a cart
		// page the customer has not given an address to.
		$shipping = new \WC_Mock_Shipping( array() );
		Functions\when( 'WC' )->alias( fn () => new \WC_Mock_WC( $this->cart, $shipping ) );

		$upsell = new Upsell( 'cosypaw', new BundlePricing( 'cosypaw', new Catalog() ), new Catalog() );

		ob_start();
		$upsell->cart_shipping_row();
		$markup = (string) ob_get_clean();

		$this->assertStringContainsString( 'cosypaw-ship-row--gap', $markup );
		$this->assertStringContainsString( '510 RSD', $markup );
		$this->assertStringContainsString( 'Dodaj još jedan peškir', $markup );
	}

	/**
	 * Two towels have already paid for three, and the totals table says so on
	 * its own row — beside the number it does not change, for the shopper who
	 * reads nothing else on the page.
	 */
	public function test_the_totals_table_offers_the_free_towel(): void {
		$markup = $this->totals_row( 2, 'cart_free_towel_row' );

		$this->assertStringContainsString( 'cosypaw-free-row', $markup );
		$this->assertStringContainsString( 'Sledeći peškir', $markup );
		$this->assertStringContainsString( 'Besplatno', $markup );
	}

	/**
	 * ...and stays quiet on a full package, where the next towel is a towel at
	 * full price. A "free" row that is not free is the one thing this must
	 * never print.
	 */
	public function test_the_free_towel_row_is_silent_on_a_full_package(): void {
		$this->assertSame( '', $this->totals_row( 3, 'cart_free_towel_row' ) );
	}

	/**
	 * Render one of the theme's totals rows against a cart of this many towels.
	 *
	 * @param int    $towels How many motifs the cart holds.
	 * @param string $method Upsell method printing the row.
	 * @return string
	 */
	private function totals_row( int $towels, string $method ): string {
		$this->cart = new \WC_Cart(
			array(
				array(
					'product_id' => self::MOTIF_ID,
					'quantity'   => $towels,
					'data'       => new \WC_Product( 'Žirafa', (string) self::LIVE_PRICES['solo'], true, self::MOTIF_ID ),
				),
			)
		);

		$pricing = new BundlePricing( 'cosypaw', new Catalog() );
		$pricing->apply_bundle_discount( $this->cart );

		ob_start();
		( new Upsell( 'cosypaw', $pricing, new Catalog() ) )->$method();

		return (string) ob_get_clean();
	}

	/**
	 * No free-delivery method, no row. An offer the checkout cannot keep is
	 * worse than no offer — the rule the whole module follows.
	 */
	public function test_the_totals_row_stays_silent_without_a_threshold(): void {
		$this->cart = new \WC_Cart(
			array(
				array(
					'product_id' => self::MOTIF_ID,
					'quantity'   => 3,
					'data'       => new \WC_Product( 'Žirafa', (string) self::LIVE_PRICES['solo'], true, self::MOTIF_ID ),
				),
			)
		);

		\WC_Shipping_Zones::$zone = new \WC_Shipping_Zone();

		$shipping = new \WC_Mock_Shipping( array( array( 'rates' => array() ) ) );
		Functions\when( 'WC' )->alias( fn () => new \WC_Mock_WC( $this->cart, $shipping ) );

		$upsell = new Upsell( 'cosypaw', new BundlePricing( 'cosypaw', new Catalog() ), new Catalog() );

		ob_start();
		$upsell->cart_shipping_row();

		$this->assertSame( '', (string) ob_get_clean() );
	}

	/**
	 * Two towels are one short of the package, and the cart says so — the third
	 * towel is free, and the bill goes down as well.
	 */
	public function test_the_cart_quotes_the_next_towel(): void {
		$markup = $this->panel( array( array( 'id' => self::MOTIF_ID, 'qty' => 2, 'price' => self::LIVE_PRICES['solo'] ) ) );

		$this->assertStringContainsString( 'cosypaw-upsell', $markup );
		// Stated as free, never as "0 RSD" — and with the reason a shopper can
		// check against the total beside it.
		$this->assertStringContainsString( 'Još jedan peškir je besplatan', $markup );
		$this->assertStringContainsString( 'ukupna cena se ne menja', $markup );
	}

	/**
	 * Each tile on the strip is an add-to-cart that comes back to the cart,
	 * rather than to the product page add_to_cart_redirect() would choose.
	 */
	public function test_the_strip_adds_from_the_cart(): void {
		$markup = $this->panel( array( array( 'id' => self::MOTIF_ID, 'qty' => 2, 'price' => self::LIVE_PRICES['solo'] ) ) );

		$this->assertStringContainsString( 'cosypaw-upsell__track', $markup );
		$this->assertStringContainsString( 'add-to-cart=' . ( self::MOTIF_ID + 1 ) . '&', $markup );
		$this->assertStringContainsString( Upsell::STAY_PARAM . '=' . Upsell::STAY_CART, $markup );
		$this->assertStringContainsString( 'http://example.test/korpa/', $markup );
	}

	/**
	 * The towel already in the cart is the one towel its owner has chosen, and
	 * a second copy of it is the least interesting thing on sale. The strip
	 * offers the other nineteen.
	 */
	public function test_the_strip_leaves_out_what_is_already_in_the_cart(): void {
		$markup = $this->panel( array( array( 'id' => self::MOTIF_ID, 'qty' => 2, 'price' => self::LIVE_PRICES['solo'] ) ) );

		$this->assertStringNotContainsString( 'add-to-cart=' . self::MOTIF_ID . '&', $markup );
		$this->assertSame( 19, substr_count( $markup, 'class="cosypaw-upsell__slide"' ) );
	}

	/**
	 * A package without motifs recorded on it holds none of the bestsellers,
	 * so they are offered from the top; one towel clears a bar of 2.000.
	 */
	public function test_a_package_only_cart_is_offered_the_first_bestseller(): void {
		Functions\when( 'wp_nonce_field' )->justReturn( '' );

		$markup = $this->panel(
			array( array( 'id' => self::DUO_ID, 'qty' => 1, 'price' => self::LIVE_PRICES['duo'] ) ),
			2000
		);

		$this->assertStringContainsString( 'Dodaj još 1', $markup );
		$this->assertStringContainsString( 'Dodajemo najprodavanije: Žirafa.', $markup );
	}

	/**
	 * Towels inside a package count as held: the fill skips them.
	 */
	public function test_the_fill_skips_towels_inside_a_package(): void {
		Functions\when( 'wp_nonce_field' )->justReturn( '' );

		$this->cart = new \WC_Cart(
			array(
				array(
					'product_id'     => self::DUO_ID,
					'quantity'       => 1,
					'cosypaw_motifs' => 'zirafa,kapibara,panda',
					'data'           => new \WC_Product( '2+1 paket', '1490', true, self::DUO_ID ),
				),
			)
		);

		$method             = new \stdClass();
		$method->id         = 'free_shipping';
		$method->requires   = 'min_amount';
		$method->min_amount = 2980;

		\WC_Shipping_Zones::$zone = new \WC_Shipping_Zone( array( $method ) );
		$shipping                 = new \WC_Mock_Shipping( array() );
		Functions\when( 'WC' )->alias( fn () => new \WC_Mock_WC( $this->cart, $shipping ) );

		$offer = ( new Upsell( 'cosypaw', new BundlePricing( 'cosypaw', new Catalog() ), new Catalog() ) )->fill_offer();

		$this->assertNotNull( $offer );
		$this->assertSame( 3, $offer['count'] );
		$this->assertSame( array( 'Pingvin', 'Koala', 'Meda' ), $offer['names'] );
	}

	/**
	 * The penguin is a variable product: WooCommerce refuses its parent
	 * without a colour. On the live cart (17 Dec) "Dodaj još 3" named Pingvin,
	 * Koala and Meda and put in only Koala and Meda. The tap adds the penguin
	 * by its first colour on sale, so every towel the button names goes in.
	 */
	public function test_the_fill_puts_the_penguin_in_by_its_colour(): void {
		$this->cart = new \WC_Cart(
			array(
				array(
					'product_id'     => self::DUO_ID,
					'quantity'       => 1,
					'cosypaw_motifs' => 'zirafa,kapibara,krofna',
					'data'           => new \WC_Product( '2+1 paket', '1490', true, self::DUO_ID ),
				),
			)
		);

		$method             = new \stdClass();
		$method->id         = 'free_shipping';
		$method->requires   = 'min_amount';
		$method->min_amount = 2980;

		\WC_Shipping_Zones::$zone = new \WC_Shipping_Zone( array( $method ) );
		$shipping                 = new \WC_Mock_Shipping( array() );
		Functions\when( 'WC' )->alias( fn () => new \WC_Mock_WC( $this->cart, $shipping ) );

		$upsell = new Upsell( 'cosypaw', new BundlePricing( 'cosypaw', new Catalog() ), new Catalog() );
		$offer  = $upsell->fill_offer();

		$this->assertNotNull( $offer );
		$this->assertSame( 'Pingvin', $offer['names'][0] );

		$penguin             = (int) $offer['motifs'][0];
		$this->cart->variable = array( $penguin );

		$this->assertTrue( $upsell->fill_cart() );

		$added = array_values( array_filter( $this->cart->get_cart(), static fn( array $line ): bool => self::DUO_ID !== $line['product_id'] ) );

		$this->assertSame( $offer['motifs'], array_column( $added, 'product_id' ) );
		$this->assertSame( 307, $added[0]['variation_id'] );
		$this->assertSame( array( 'attribute_boja' => 'Plava' ), $added[0]['variation'] );
	}

	/**
	 * The strip's penguin tile names a colour: a bare add-to-cart of the
	 * variable parent is refused, on the link and over AJAX alike.
	 */
	public function test_the_penguin_tile_adds_a_colour(): void {
		$markup = $this->panel( array( array( 'id' => self::MOTIF_ID, 'qty' => 3, 'price' => self::LIVE_PRICES['solo'] ) ) );

		$this->assertMatchesRegularExpression( '/add-to-cart=\d+&amp;variation_id=307&amp;attribute_boja=Plava&amp;cosypaw-stay=|add-to-cart=\d+&variation_id=307&attribute_boja=Plava&cosypaw-stay=/', $markup );
	}

	/**
	 * A penguin row without a colour on sale cannot be added, so the button
	 * does not name it: the next bestseller takes its place.
	 */
	public function test_the_fill_passes_over_a_penguin_without_a_colour(): void {
		$this->row_extra = array();

		$this->cart = new \WC_Cart(
			array(
				array(
					'product_id'     => self::DUO_ID,
					'quantity'       => 1,
					'cosypaw_motifs' => 'zirafa,kapibara,krofna',
					'data'           => new \WC_Product( '2+1 paket', '1490', true, self::DUO_ID ),
				),
			)
		);

		$method             = new \stdClass();
		$method->id         = 'free_shipping';
		$method->requires   = 'min_amount';
		$method->min_amount = 2980;

		\WC_Shipping_Zones::$zone = new \WC_Shipping_Zone( array( $method ) );
		$shipping                 = new \WC_Mock_Shipping( array() );
		Functions\when( 'WC' )->alias( fn () => new \WC_Mock_WC( $this->cart, $shipping ) );

		$offer = ( new Upsell( 'cosypaw', new BundlePricing( 'cosypaw', new Catalog() ), new Catalog() ) )->fill_offer();

		$this->assertNotNull( $offer );
		$this->assertSame( 3, $offer['count'] );
		$this->assertNotContains( 'Pingvin', $offer['names'] );
		$this->assertSame( array( 'Koala', 'Meda' ), array_slice( $offer['names'], 0, 2 ) );
	}

	/**
	 * A whole package is already at an optimum — the fourth towel is full price
	 * — and with no threshold there is no price argument left to make. The
	 * strip stays anyway, under a plain heading: the rest of the range is
	 * still the rest of the range.
	 */
	public function test_a_complete_package_still_gets_the_strip(): void {
		$markup = $this->panel( array( array( 'id' => self::MOTIF_ID, 'qty' => 3, 'price' => self::LIVE_PRICES['solo'] ) ) );

		$this->assertStringContainsString( 'Možda vam se svidi', $markup );
		$this->assertStringNotContainsString( 'Još malo, pa povoljnije', $markup );
		$this->assertSame( 19, substr_count( $markup, 'class="cosypaw-upsell__slide"' ) );
	}

	/**
	 * Free delivery won used to silence the cart, as if the buyer had nothing
	 * left to want. They are the buyer with the best reason to add a towel —
	 * it rides on a delivery already paid for — so the strip says that.
	 */
	public function test_won_delivery_keeps_the_strip(): void {
		$markup = $this->panel(
			array( array( 'id' => self::MOTIF_ID, 'qty' => 3, 'price' => self::LIVE_PRICES['solo'] ) ),
			1400
		);

		$this->assertStringContainsString( 'Dostava je na nama', $markup );
		$this->assertStringContainsString( 'cosypaw-upsell__ship--earned', $markup );
		$this->assertStringContainsString( 'cosypaw-upsell__track', $markup );
		$this->assertStringNotContainsString( 'cosypaw-upsell__bar', $markup );
	}

	/**
	 * Short of the bar, the panel's delivery line says what the bar is worth.
	 */
	public function test_the_panel_prices_the_postage(): void {
		// The cart page answers with the fill button now; the checkout's strip
		// still carries the delivery line.
		Functions\when( 'wp_nonce_field' )->justReturn( '' );
		$this->panel(
			array( array( 'id' => self::DUO_ID, 'qty' => 1, 'price' => self::LIVE_PRICES['duo'] ) ),
			2400
		);

		ob_start();
		( new Upsell( 'cosypaw', new BundlePricing( 'cosypaw', new Catalog() ), new Catalog() ) )->checkout_panel();
		$markup = (string) ob_get_clean();

		$this->assertStringContainsString( 'do besplatne dostave, umesto 500–700 RSD poštarine kuriru', $markup );
	}

	/**
	 * A towel just taken out of the cart leads the strip, so a second thought
	 * is one click from being undone.
	 */
	public function test_a_removed_towel_leads_the_strip(): void {
		Functions\when( 'is_cart' )->justReturn( true );
		Functions\when( 'is_main_query' )->justReturn( true );
		Functions\when( 'in_the_loop' )->justReturn( true );

		$this->cart          = new \WC_Cart();
		$this->cart->removed = array(
			'a' => array( 'product_id' => self::MOTIF_ID + 4 ),
			'b' => array( 'product_id' => self::MOTIF_ID + 7 ),
		);

		$upsell = new Upsell( 'cosypaw', new BundlePricing( 'cosypaw', new Catalog() ), new Catalog() );
		$markup = $upsell->append_empty_cart_picks( '' );

		preg_match_all( '/add-to-cart=(\d+)&/', $markup, $ids );

		$this->assertSame(
			array( self::MOTIF_ID + 7, self::MOTIF_ID + 4, self::MOTIF_ID ),
			array_map( 'intval', array_slice( $ids[1], 0, 3 ) )
		);
		$this->assertSame( 20, count( $ids[1] ) );
	}

	/**
	 * The checkout carries the same offer, on a link that returns to the
	 * checkout — following it back to the cart would be a detour around the
	 * form the buyer is standing in front of.
	 */
	public function test_the_checkout_returns_to_the_checkout(): void {
		$this->cart = new \WC_Cart(
			array(
				array(
					'product_id' => self::MOTIF_ID,
					'quantity'   => 2,
					'data'       => new \WC_Product( 'Žirafa', (string) self::LIVE_PRICES['solo'], true, self::MOTIF_ID ),
				),
			)
		);

		$pricing = new BundlePricing( 'cosypaw', new Catalog() );
		$upsell  = new Upsell( 'cosypaw', $pricing, new Catalog() );

		ob_start();
		$upsell->checkout_panel();
		$markup = (string) ob_get_clean();

		$this->assertStringContainsString( Upsell::STAY_PARAM . '=' . Upsell::STAY_CHECKOUT, $markup );
		$this->assertStringContainsString( 'http://example.test/placanje/', $markup );
	}

	/**
	 * The checkout strip rides the order review's refresh, so a towel added
	 * from it leaves the rail without a reload.
	 */
	public function test_the_checkout_strip_is_an_order_review_fragment(): void {
		$this->cart = new \WC_Cart(
			array(
				array(
					'product_id' => self::MOTIF_ID,
					'quantity'   => 2,
					'data'       => new \WC_Product( 'Žirafa', (string) self::LIVE_PRICES['solo'], true, self::MOTIF_ID ),
				),
			)
		);

		$pricing   = new BundlePricing( 'cosypaw', new Catalog() );
		$upsell    = new Upsell( 'cosypaw', $pricing, new Catalog() );
		$fragments = $upsell->checkout_fragment( array( 'keep' => 'x' ) );

		$this->assertSame( 'x', $fragments['keep'] );
		$this->assertStringStartsWith( '<div class="cosypaw-upsell-slot" data-upsell-panel>', $fragments['div[data-upsell-panel]'] );
		$this->assertStringContainsString( Upsell::STAY_PARAM . '=' . Upsell::STAY_CHECKOUT, $fragments['div[data-upsell-panel]'] );
	}

	/**
	 * The thank-you page offers the rest of the range — never the towel the
	 * order it is confirming already contains.
	 */
	public function test_the_thankyou_page_skips_what_was_just_bought(): void {
		$order = new \WC_Mock_Order( 'processing', array( new \WC_Mock_Order_Item( self::MOTIF_ID ) ) );

		Functions\when( 'wc_get_order' )->justReturn( $order );

		ob_start();
		( new Upsell( 'cosypaw', new BundlePricing( 'cosypaw', new Catalog() ), new Catalog() ) )->thankyou_picks( 7 );
		$markup = (string) ob_get_clean();

		$this->assertStringContainsString( 'cosypaw-picks', $markup );
		$this->assertSame( 3, substr_count( $markup, 'cosypaw-picks__card' ) );
		$this->assertStringNotContainsString( '/peskiric/zirafa/', $markup );
	}

	/**
	 * The same template renders a failed order, where the page is asking to be
	 * paid rather than confirming anything. Nothing is sold over the top of it.
	 */
	public function test_a_failed_order_gets_no_picks(): void {
		$order = new \WC_Mock_Order( 'failed', array( new \WC_Mock_Order_Item( self::MOTIF_ID ) ) );

		Functions\when( 'wc_get_order' )->justReturn( $order );

		ob_start();
		( new Upsell( 'cosypaw', new BundlePricing( 'cosypaw', new Catalog() ), new Catalog() ) )->thankyou_picks( 7 );

		$this->assertSame( '', (string) ob_get_clean() );
	}

	/**
	 * An empty cart has no collaterals and no hook of its own, so the strip is
	 * appended to the page content the cart shortcode has already rendered.
	 */
	public function test_an_empty_cart_gets_the_whole_strip_under_its_content(): void {
		Functions\when( 'is_cart' )->justReturn( true );
		Functions\when( 'is_main_query' )->justReturn( true );
		Functions\when( 'in_the_loop' )->justReturn( true );

		$this->cart = new \WC_Cart();

		$upsell = new Upsell( 'cosypaw', new BundlePricing( 'cosypaw', new Catalog() ), new Catalog() );
		$markup = $upsell->append_empty_cart_picks( '<p class="cart-empty">Vaša korpa je trenutno prazna.</p>' );

		$this->assertStringContainsString( 'Vaša korpa je trenutno prazna.', $markup );
		$this->assertStringContainsString( 'cosypaw-upsell--empty', $markup );
		$this->assertStringContainsString( 'data-upsell-slider', $markup );
		$this->assertStringContainsString( 'cosypaw-stay=cart', $markup );
	}

	/**
	 * A cart with something in it already carries the strip beside its totals.
	 * A second copy under the table would be the same offer made twice.
	 */
	public function test_a_filled_cart_leaves_its_content_alone(): void {
		Functions\when( 'is_cart' )->justReturn( true );
		Functions\when( 'is_main_query' )->justReturn( true );
		Functions\when( 'in_the_loop' )->justReturn( true );

		$this->cart = new \WC_Cart(
			array(
				array(
					'product_id' => self::MOTIF_ID,
					'quantity'   => 1,
					'data'       => new \WC_Product( 'Žirafa', (string) self::LIVE_PRICES['solo'], true, self::MOTIF_ID ),
				),
			)
		);

		$upsell = new Upsell( 'cosypaw', new BundlePricing( 'cosypaw', new Catalog() ), new Catalog() );

		$this->assertSame( '<p>korpa</p>', $upsell->append_empty_cart_picks( '<p>korpa</p>' ) );
	}

	/**
	 * The filter runs on every page's content; only the cart page is its own.
	 */
	public function test_every_other_page_keeps_its_content(): void {
		Functions\when( 'is_cart' )->justReturn( false );
		Functions\when( 'is_main_query' )->justReturn( true );
		Functions\when( 'in_the_loop' )->justReturn( true );

		$this->cart = new \WC_Cart();

		$upsell = new Upsell( 'cosypaw', new BundlePricing( 'cosypaw', new Catalog() ), new Catalog() );

		$this->assertSame( '<p>o nama</p>', $upsell->append_empty_cart_picks( '<p>o nama</p>' ) );
	}
}
