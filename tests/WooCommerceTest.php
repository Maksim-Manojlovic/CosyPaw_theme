<?php
/**
 * Unit tests for the WooCommerce integration and Bootstrap's conditional
 * instantiation. Uses Brain\Monkey to mock WordPress functions — no full
 * WordPress install required.
 *
 * @package CosyPaw\Tests
 */

declare(strict_types=1);

namespace Theme\Tests;

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;
use Theme\Bootstrap;
use Theme\Catalog;
use Theme\WooCommerce;

// --- Minimal runtime constants the theme files expect (normally from WP core). ---
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}
if ( ! defined( 'HOUR_IN_SECONDS' ) ) {
	define( 'HOUR_IN_SECONDS', 3600 );
}

require_once __DIR__ . '/stubs.php';
require_once dirname( __DIR__ ) . '/inc/Stock.php';
require_once dirname( __DIR__ ) . '/inc/PackedStock.php';

// The runtime theme is NOT Composer-autoloaded (it uses spl_autoload_register in
// functions.php). For tests we require the classes under test directly.
require_once dirname( __DIR__ ) . '/inc/Setup.php';
require_once dirname( __DIR__ ) . '/inc/Assets.php';
require_once dirname( __DIR__ ) . '/inc/Catalog.php';
require_once dirname( __DIR__ ) . '/inc/ProductCategories.php';
require_once dirname( __DIR__ ) . '/inc/ProductSeeder.php';
require_once dirname( __DIR__ ) . '/inc/ProductNames.php';
require_once dirname( __DIR__ ) . '/inc/CheckoutSetup.php';
require_once dirname( __DIR__ ) . '/inc/WooCommerce.php';
require_once dirname( __DIR__ ) . '/inc/BundlePricing.php';
require_once dirname( __DIR__ ) . '/inc/FloatingCart.php';
require_once dirname( __DIR__ ) . '/inc/Upsell.php';
require_once dirname( __DIR__ ) . '/inc/ShopStrings.php';
require_once dirname( __DIR__ ) . '/inc/Seo.php';
require_once dirname( __DIR__ ) . '/inc/SeoFallbacks.php';
require_once dirname( __DIR__ ) . '/inc/UserPrivacy.php';
require_once dirname( __DIR__ ) . '/inc/ShareImage.php';
require_once dirname( __DIR__ ) . '/inc/ProductCopy.php';
require_once dirname( __DIR__ ) . '/inc/Pages.php';
require_once dirname( __DIR__ ) . '/inc/NavMenu.php';
require_once dirname( __DIR__ ) . '/inc/ProductLine.php';
require_once dirname( __DIR__ ) . '/inc/Cloths.php';
require_once dirname( __DIR__ ) . '/inc/Pillows.php';
require_once dirname( __DIR__ ) . '/inc/LongTowels.php';
require_once dirname( __DIR__ ) . '/inc/Dugonja.php';
require_once dirname( __DIR__ ) . '/inc/NewTowels.php';
require_once dirname( __DIR__ ) . '/inc/Wording.php';
require_once dirname( __DIR__ ) . '/inc/Sizes.php';
require_once dirname( __DIR__ ) . '/inc/Swatches.php';
require_once dirname( __DIR__ ) . '/inc/PenguinColours.php';
require_once dirname( __DIR__ ) . '/inc/PenguinFamily.php';
require_once dirname( __DIR__ ) . '/inc/GiftBundles.php';
require_once dirname( __DIR__ ) . '/inc/GiftBundlePicker.php';
require_once dirname( __DIR__ ) . '/inc/ProductVideos.php';
require_once dirname( __DIR__ ) . '/inc/CategoryHubs.php';
require_once dirname( __DIR__ ) . '/inc/ProductLinks.php';
require_once dirname( __DIR__ ) . '/inc/ShopLoop.php';
require_once dirname( __DIR__ ) . '/inc/Templates.php';
require_once dirname( __DIR__ ) . '/inc/BlackFriday.php';
require_once dirname( __DIR__ ) . '/inc/MiniCart.php';
require_once dirname( __DIR__ ) . '/inc/ReviewRequest.php';
require_once dirname( __DIR__ ) . '/inc/Reviews.php';
require_once dirname( __DIR__ ) . '/inc/MetaPixel.php';
require_once dirname( __DIR__ ) . '/inc/CheckoutAssurance.php';
require_once dirname( __DIR__ ) . '/inc/ProductSchema.php';
require_once dirname( __DIR__ ) . '/inc/Bootstrap.php';

final class WooCommerceTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();

		// The builder's own page does not exist here, so links fall back to
		// the front page's builder (Pages::builder_url()).
		Functions\when( 'get_page_by_path' )->justReturn( null );

		// No-op stubs for the WP hook/registration functions used in constructors.
		Functions\stubs(
			array(
				'add_action'         => true,
				'add_filter'         => true,
				'remove_action'      => true,
				'add_theme_support'  => true,
				'register_nav_menus' => true,
				'load_theme_textdomain' => true,
				// CheckoutSetup registers one filter only outside wp-admin.
				'is_admin'           => false,
				'untrailingslashit'  => static fn( $s ) => rtrim( (string) $s, '/' ),
				// Faithful enough to WordPress's own to be worth testing links
				// against: both signatures, and the URL it is handed is kept.
				'add_query_arg'      => static function ( $key, $value = '', $url = '' ) {
					$args = is_array( $key ) ? $key : array( $key => $value );
					$base = is_array( $key ) ? (string) $value : (string) $url;
					$base = '' !== $base ? $base : 'http://example.test/';

					return $base . ( str_contains( $base, '?' ) ? '&' : '?' ) . http_build_query( $args );
				},
				'esc_url_raw'        => static fn( $url ) => $url,
				'wp_unslash'         => static fn( $value ) => $value,
				'wp_trim_words'      => static fn( $text, $words = 55, $more = '…' ) => $text,
				'wc_get_cart_url'    => 'http://example.test/korpa/',
				'wc_get_page_permalink' => static fn( $page ) => 'http://example.test/' . $page . '/',
				'absint'             => static fn( $value ) => abs( (int) $value ),
				'esc_html'           => static fn( $text ) => $text,
				// i18n stubs return the original string.
				'__'                 => static fn( $text ) => $text,
				'esc_html__'         => static fn( $text ) => $text,
				// Per-product name overrides: default to the source language,
				// where no override is ever consulted.
				'determine_locale'   => 'sr_RS',
				'get_post_meta'      => '',
				// Mapped products default to on-sale and purchasable.
				'get_post_status'    => 'publish',
				'wc_get_product'     => static fn() => new \WC_Product(),
				'esc_url'            => static fn( $url ) => $url,
				'esc_attr'           => static fn( $text ) => $text,
				'home_url'           => static fn( $path = '/' ) => 'http://example.test' . $path,
				'apply_filters'      => static fn( $hook, $value = null ) => $value,
				'get_permalink'      => static fn( $id ) => 'http://example.test/product/' . $id . '/',
			)
		);

		// A WooCommerce with no cart session, which is what a unit test has.
		// Another test file defines WC(), so leaving it unmocked here is an
		// error rather than a function_exists() miss.
		Functions\when( 'WC' )->justReturn( (object) array( 'cart' => null ) );
	}

	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}

	/**
	 * The woocommerce_loop_add_to_cart_args filter must append the theme's
	 * custom CSS class while preserving the existing class.
	 */
	public function test_loop_add_to_cart_args_appends_custom_class(): void {
		$wc = new WooCommerce( 'cosypaw', new Catalog() );

		$args   = array( 'class' => 'button add_to_cart_button' );
		$result = $wc->loop_add_to_cart_args( $args, (object) array() );

		$this->assertArrayHasKey( 'class', $result );
		$this->assertStringContainsString( 'cosypaw-add-to-cart', $result['class'] );
		// Original classes are preserved.
		$this->assertStringContainsString( 'button', $result['class'] );
		$this->assertStringContainsString( 'add_to_cart_button', $result['class'] );
	}

	/**
	 * Works even when no class key is present initially.
	 */
	public function test_loop_add_to_cart_args_handles_missing_class(): void {
		$wc     = new WooCommerce( 'cosypaw', new Catalog() );
		$result = $wc->loop_add_to_cart_args( array(), (object) array() );

		$this->assertSame( 'cosypaw-add-to-cart', $result['class'] );
	}

	/**
	 * inject_product_ids() adds product_id, add_to_cart_url and permalink to
	 * mapped rows only.
	 */
	public function test_inject_product_ids_adds_mapped_ids(): void {
		Functions\when( 'get_option' )->justReturn( array( 'zirafa' => 42 ) );

		$wc   = new WooCommerce( 'cosypaw', new Catalog() );
		$rows = array(
			array( 'id' => 'zirafa', 'name' => 'Žirafa' ),
			array( 'id' => 'koala', 'name' => 'Koala' ),
		);
		$out = $wc->inject_product_ids( $rows );

		$this->assertSame( 42, $out[0]['product_id'] );
		$this->assertArrayHasKey( 'add_to_cart_url', $out[0] );
		// The permalink is what puts a review form within reach of the grid: no
		// link on the card, no way for a customer to ever reach one.
		$this->assertSame( 'http://example.test/product/42/', $out[0]['permalink'] );
		// Unmapped row is untouched.
		$this->assertArrayNotHasKey( 'product_id', $out[1] );
		$this->assertArrayNotHasKey( 'permalink', $out[1] );
	}

	/**
	 * Only the package takes the posted towels. The Black Friday gift the
	 * cart adds in the same request used to pick them up too, and the order
	 * listed — and took off the shelf — the same towels twice.
	 */
	public function test_only_the_package_carries_the_towels(): void {
		Functions\when( 'get_option' )->alias(
			static fn( string $name, $fallback = false ) => WooCommerce::PACKAGE_MAP_OPTION === $name ? array( 'solo' => 34, 'duo' => 35 ) : $fallback
		);

		$wc = new WooCommerce( 'cosypaw', new Catalog() );

		Functions\when( 'sanitize_text_field' )->alias( static fn( $value ) => trim( (string) $value ) );
		Functions\when( 'get_template_directory_uri' )->justReturn( 'http://example.test/wp-content/themes/cosypaw' );

		$_REQUEST['cosypaw_motifs'] = 'sova,zeka';
		try {
			$this->assertSame( array( 'cosypaw_motifs' => 'sova,zeka' ), $wc->add_motifs_cart_item_data( array(), 35 ) );
			$this->assertSame( array( 'cosypaw_gift' => 'cloths:1' ), $wc->add_motifs_cart_item_data( array( 'cosypaw_gift' => 'cloths:1' ), 61 ) );
		} finally {
			unset( $_REQUEST['cosypaw_motifs'] );
		}
	}

	/**
	 * A manual per-locale name set on the product overrides the Catalog's
	 * gettext name everywhere the catalog is rendered.
	 */
	public function test_inject_product_ids_applies_manual_name_override(): void {
		Functions\when( 'get_option' )->justReturn( array( 'zirafa' => 42 ) );
		Functions\when( 'determine_locale' )->justReturn( 'en_US' );
		Functions\when( 'get_post_meta' )->alias(
			static fn( $post_id, $key ) => ( 42 === $post_id && '_cosypaw_name_en_US' === $key ) ? 'Gentle Giraffe' : ''
		);

		$wc   = new WooCommerce( 'cosypaw', new Catalog() );
		$rows = array(
			array( 'id' => 'zirafa', 'name' => 'Giraffe' ),
			array( 'id' => 'koala', 'name' => 'Koala' ),
		);
		$out = $wc->inject_product_ids( $rows );

		$this->assertSame( 'Gentle Giraffe', $out[0]['name'] );
		// Unmapped row keeps its translated name.
		$this->assertSame( 'Koala', $out[1]['name'] );
	}

	/**
	 * A retired (trashed) product is flagged unavailable so the front page can
	 * drop its tile, while the row itself stays in the catalog for order history.
	 */
	public function test_inject_product_ids_flags_retired_products_unavailable(): void {
		Functions\when( 'get_option' )->justReturn( array( 'zirafa' => 42, 'koala' => 43 ) );
		Functions\when( 'get_post_status' )->alias( static fn( $id ) => 42 === $id ? 'trash' : 'publish' );

		$wc  = new WooCommerce( 'cosypaw', new Catalog() );
		$out = $wc->inject_product_ids(
			array(
				array( 'id' => 'zirafa', 'name' => 'Žirafa' ),
				array( 'id' => 'koala', 'name' => 'Koala' ),
			)
		);

		$this->assertFalse( $out[0]['available'] );
		$this->assertTrue( $out[1]['available'] );
		// The retired row is still present, name intact.
		$this->assertSame( 'Žirafa', $out[0]['name'] );
	}

	/**
	 * With no override stored, the name and price come from the WooCommerce
	 * product — editing either in wp-admin has to reach the landing page.
	 */
	public function test_inject_product_ids_takes_name_and_price_from_the_product(): void {
		Functions\when( 'get_option' )->justReturn( array( 'zirafa' => 42 ) );
		Functions\when( 'determine_locale' )->justReturn( 'en_US' );
		Functions\when( 'get_post_meta' )->justReturn( '' );
		Functions\when( 'wc_get_product' )->justReturn( new \WC_Product( 'Zirafica', '990' ) );

		$wc  = new WooCommerce( 'cosypaw', new Catalog() );
		$out = $wc->inject_product_ids(
			array( array( 'id' => 'zirafa', 'name' => 'Žirafa', 'price' => 790 ) )
		);

		$this->assertSame( 'Zirafica', $out[0]['name'] );
		$this->assertSame( 990, $out[0]['price'] );
	}

	/**
	 * A package's advertised per-towel price is recomputed from the price
	 * WooCommerce actually charges, so the two can never drift apart.
	 */
	public function test_inject_package_ids_recomputes_per_unit_price(): void {
		Functions\when( 'get_option' )->justReturn( array( 'trio' => 42 ) );
		Functions\when( 'wc_get_product' )->justReturn( new \WC_Product( 'Trio paket', '1800' ) );

		$wc  = new WooCommerce( 'cosypaw', new Catalog() );
		$out = $wc->inject_package_ids(
			array( array( 'id' => 'trio', 'name' => 'Trio paket', 'qty' => 3, 'price' => 1600, 'per' => 534 ) )
		);

		$this->assertSame( 1800, $out[0]['price'] );
		$this->assertSame( 600, $out[0]['per'] );
	}

	/**
	 * cart_count_fragment() exposes the nav badge under the selector WooCommerce
	 * swaps on AJAX add-to-cart, hidden at zero items.
	 */
	public function test_cart_count_fragment_outputs_badge_selector(): void {
		// WC() is mocked to an empty cart rather than left undefined: Brain\Monkey
		// declares a mocked function for the whole process, so a sibling test
		// file that mocks WC() would otherwise decide this one's branch.
		$holder = new \stdClass();
		$holder->cart = new \WC_Cart();
		Functions\when( 'WC' )->justReturn( $holder );

		$wc        = new WooCommerce( 'cosypaw', new Catalog() );
		$fragments = $wc->cart_count_fragment( array() );

		$this->assertArrayHasKey( 'span.cart-btn__badge', $fragments );
		$this->assertStringContainsString( 'cart-btn__badge', $fragments['span.cart-btn__badge'] );
		// Zero items → hidden.
		$this->assertStringContainsString( 'hidden', $fragments['span.cart-btn__badge'] );
		// The replacement swaps the whole element, so the marker that keeps the
		// demo cart off a live badge has to come back with it.
		$this->assertStringContainsString( 'data-cart-owner="wc"', $fragments['span.cart-btn__badge'] );
	}

	/**
	 * Conditional instantiation (negative branch): when the WooCommerce class is
	 * NOT defined, Bootstrap must register an admin_notices hook instead of
	 * building the WooCommerce module.
	 *
	 * This process intentionally does not define a `WooCommerce` class, so
	 * class_exists('WooCommerce') is false.
	 */
	public function test_bootstrap_registers_admin_notice_when_woocommerce_missing(): void {
		$this->assertFalse(
			class_exists( 'WooCommerce' ),
			'Test precondition: WooCommerce must be undefined in this process.'
		);

		$registered_hooks = array();
		Functions\when( 'add_action' )->alias(
			static function ( $hook, $callback = null ) use ( &$registered_hooks ) {
				$registered_hooks[] = $hook;
				return true;
			}
		);
		Functions\when( 'get_template_directory' )->justReturn( '/tmp/cosypaw' );
		Functions\when( 'get_template_directory_uri' )->justReturn( 'http://example.test/wp-content/themes/cosypaw' );

		new Bootstrap( 'cosypaw' );

		$this->assertContains(
			'admin_notices',
			$registered_hooks,
			'Bootstrap should register an admin notice when WooCommerce is inactive.'
		);
	}

	/**
	 * Conditional instantiation (positive branch): when a `WooCommerce` class
	 * exists, Bootstrap builds the WooCommerce module and does NOT register the
	 * "missing WooCommerce" admin notice.
	 *
	 * Run in a separate process so defining the stub class does not leak into the
	 * negative-branch test above.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_bootstrap_builds_woocommerce_when_active(): void {
		if ( ! class_exists( 'WooCommerce' ) ) {
			// Stand-in for the real WooCommerce plugin class.
			eval( 'class WooCommerce {}' );
		}

		$registered_hooks = array();
		Functions\when( 'add_action' )->alias(
			static function ( $hook, $callback = null ) use ( &$registered_hooks ) {
				$registered_hooks[] = $hook;
				return true;
			}
		);
		Functions\when( 'get_template_directory' )->justReturn( '/tmp/cosypaw' );
		Functions\when( 'get_template_directory_uri' )->justReturn( 'http://example.test/wp-content/themes/cosypaw' );

		new Bootstrap( 'cosypaw' );

		$this->assertNotContains(
			'admin_notices',
			$registered_hooks,
			'Bootstrap should NOT register the missing-WooCommerce notice when WC is active.'
		);
	}

	/**
	 * A motif page routes to the package builder with that motif carried along,
	 * so the single-towel page still argues for the offer the shop is built on.
	 */
	public function test_bundle_cta_links_the_motif_into_the_builder(): void {
		Functions\when( 'get_option' )->justReturn( array( 'zirafa' => 42 ) );
		Functions\when( 'wc_get_product' )->justReturn( new \WC_Product( 'Žirafa', '790', true, 42 ) );

		$wc = new WooCommerce( 'cosypaw', new Catalog() );

		ob_start();
		$wc->bundle_cta();
		$out = (string) ob_get_clean();

		$this->assertStringContainsString( 'motif=zirafa', $out );
		$this->assertStringContainsString( '#napravi-paket', $out );
		$this->assertStringContainsString( 'Dodaj u paket', $out );
	}

	/**
	 * Out of stock is not retired: the row stays available, flagged sold out,
	 * so its card is printed marked "Rasprodato" rather than dropped.
	 */
	public function test_inject_product_ids_flags_a_sold_out_motif(): void {
		Functions\when( 'get_option' )->justReturn( array( 'zirafa' => 42 ) );
		Functions\when( 'determine_locale' )->justReturn( 'en_US' );
		Functions\when( 'get_post_meta' )->justReturn( '' );

		$product           = new \WC_Product( 'Žirafa', '790', true, 42 );
		$product->in_stock = false;
		Functions\when( 'wc_get_product' )->justReturn( $product );

		$out = ( new WooCommerce( 'cosypaw', new Catalog() ) )->inject_product_ids(
			array( array( 'id' => 'zirafa', 'name' => 'Žirafa', 'price' => 790 ) )
		);

		$this->assertTrue( $out[0]['sold_out'] );
		$this->assertTrue( $out[0]['available'] );
	}

	/**
	 * A sold-out motif's page has nowhere to send the towel: the builder
	 * would refuse it, so the way there is not printed.
	 */
	public function test_bundle_cta_is_silent_on_a_sold_out_motif(): void {
		Functions\when( 'get_option' )->justReturn( array( 'zirafa' => 42 ) );

		$product           = new \WC_Product( 'Žirafa', '790', true, 42 );
		$product->in_stock = false;
		Functions\when( 'wc_get_product' )->justReturn( $product );

		ob_start();
		( new WooCommerce( 'cosypaw', new Catalog() ) )->bundle_cta();
		$this->assertSame( '', (string) ob_get_clean() );
	}

	/**
	 * The offer the rest of the site makes — the price per piece falling, the
	 * free towel — has to survive the trip to a product page, which is where a
	 * customer decides between one towel and three.
	 */
	public function test_bundle_cta_states_the_package_offer(): void {
		Functions\when( 'get_option' )->justReturn( array( 'zirafa' => 42 ) );
		Functions\when( 'wc_get_product' )->justReturn( new \WC_Product( 'Žirafa', '790', true, 42 ) );

		$wc = new WooCommerce( 'cosypaw', new Catalog() );

		ob_start();
		$wc->bundle_cta();
		$out = (string) ob_get_clean();

		$this->assertStringContainsString( '2+1 paket', $out );
		$this->assertStringContainsString( '2+1 BESPLATNO', $out );
		// Every row is a way in, with the size it names already chosen.
		$this->assertStringContainsString( 'package=duo', $out );

		// Free delivery belongs to the threshold, not to a bundle: the seed
		// package (1.490) sits under CheckoutSetup::FREE_SHIPPING_MIN, so the
		// row has to stay quiet rather than promise what checkout will bill for.
		$this->assertStringNotContainsString( 'Besplatna dostava', $out );
	}

	/**
	 * The free-delivery claim is arithmetic against the threshold, not a flag
	 * on the Trio. It used to be authored per package, so a reprice that moved
	 * the Trio under the bar left the card promising delivery the cart would
	 * still bill for. It now tracks whatever WooCommerce charges.
	 */
	public function test_inject_package_ids_derives_free_shipping_from_the_threshold(): void {
		Functions\when( 'get_option' )->justReturn( array( 'trio' => 42 ) );

		$row = static fn(): array => array(
			array( 'id' => 'trio', 'name' => 'Trio paket', 'qty' => 3, 'price' => 1580, 'free_ship' => true ),
		);

		$wc = new WooCommerce( 'cosypaw', new Catalog() );

		// Either side of the bar, wherever it is set.
		$bar = \Theme\CheckoutSetup::FREE_SHIPPING_MIN;

		Functions\when( 'wc_get_product' )->justReturn( new \WC_Product( 'Trio paket', (string) ( $bar - 100 ) ) );
		$under = $wc->inject_package_ids( $row() );
		$this->assertFalse( $under[0]['free_ship'] );

		Functions\when( 'wc_get_product' )->justReturn( new \WC_Product( 'Trio paket', (string) ( $bar + 100 ) ) );
		$over = $wc->inject_package_ids( $row() );
		$this->assertTrue( $over[0]['free_ship'] );
	}

	/**
	 * Adding a towel used to end the conversation on the page it started. The
	 * panel only appears for the product that was just added.
	 */
	public function test_added_panel_answers_what_now(): void {
		Functions\when( 'get_option' )->justReturn( array( 'zirafa' => 42 ) );
		Functions\when( 'wc_get_product' )->justReturn( new \WC_Product( 'Žirafa', '790', true, 42 ) );

		$wc = new WooCommerce( 'cosypaw', new Catalog() );

		$_GET['cosypaw-added'] = '42';
		ob_start();
		$wc->added_panel();
		$out = (string) ob_get_clean();
		unset( $_GET['cosypaw-added'] );

		$this->assertStringContainsString( 'Žirafa', $out );
		$this->assertStringContainsString( 'Napravi paket', $out );
		$this->assertStringContainsString( 'Nastavi kupovinu', $out );
		$this->assertStringContainsString( '2+1 paket', $out );
	}

	/**
	 * Most motifs have no review of their own, and an empty product page reads
	 * as a shop nobody has bought from. The newest review from anywhere in the
	 * shop stands in — carrying the name of the towel it was written about,
	 * because without it the quote would be a review of this one.
	 */
	public function test_review_proof_borrows_the_shops_newest_when_a_motif_has_none(): void {
		Functions\when( 'get_option' )->justReturn( array( 'zirafa' => 42 ) );
		Functions\when( 'wc_get_product' )->justReturn( new \WC_Product( 'Žirafa', '790', true, 42 ) );
		Functions\when( 'get_comments' )->justReturn( array() );
		Functions\when( 'get_transient' )->justReturn(
			array(
				array(
					'product_id' => 7,
					'rating'     => 5,
					'author'     => 'Milica',
					'text'       => 'Ćerka bira baš ovaj svako veče.',
					'id'         => 3,
				),
			)
		);
		Functions\when( 'get_the_title' )->justReturn( 'Pingvin' );

		$wc = new WooCommerce( 'cosypaw', new Catalog() );

		ob_start();
		$wc->review_proof();
		$out = (string) ob_get_clean();

		$this->assertStringContainsString( 'Milica', $out );
		$this->assertStringContainsString( 'o proizvodu', $out );
		$this->assertStringContainsString( 'Pingvin', $out );
		// A borrowed review must never carry this product's structured data.
		$this->assertStringNotContainsString( 'itemprop', $out );
	}

	/**
	 * Once the towel has a review of its own, that is the one worth quoting —
	 * and it needs no "about" label, because it is about this page.
	 */
	public function test_review_proof_prefers_the_products_own_review(): void {
		Functions\when( 'get_option' )->justReturn( array( 'zirafa' => 42 ) );
		Functions\when( 'wc_get_product' )->justReturn( new \WC_Product( 'Žirafa', '790', true, 42 ) );
		Functions\when( 'get_comments' )->justReturn(
			array(
				(object) array(
					'comment_ID'      => 12,
					'comment_author'  => 'Jelena',
					'comment_content' => 'Stigao brzo, mekan i baš onakav kao na slici.',
				),
			)
		);
		Functions\when( 'get_comment_meta' )->justReturn( 5 );

		$wc = new WooCommerce( 'cosypaw', new Catalog() );

		ob_start();
		$wc->review_proof();
		$out = (string) ob_get_clean();

		$this->assertStringContainsString( 'Jelena', $out );
		$this->assertStringNotContainsString( 'o proizvodu', $out );
	}

	/**
	 * The invitation replaces an empty tab and leaves a full one alone.
	 */
	public function test_reviews_tab_intro_only_wraps_an_empty_tab(): void {
		Functions\when( 'get_option' )->justReturn( array( 'zirafa' => 42 ) );

		$product = new \WC_Product( 'Žirafa', '790', true, 42 );
		Functions\when( 'wc_get_product' )->justReturn( $product );

		$wc   = new WooCommerce( 'cosypaw', new Catalog() );
		$tabs = array( 'reviews' => array( 'callback' => static fn() => print 'WOO' ) );

		$empty = $wc->reviews_tab_intro( $tabs );
		ob_start();
		call_user_func( $empty['reviews']['callback'] );
		$out = (string) ob_get_clean();

		$this->assertStringContainsString( 'Budi prvi', $out );
		$this->assertStringContainsString( 'Žirafa', $out );
		// Wrapping, not replacing: WooCommerce's own tab still runs.
		$this->assertStringContainsString( 'WOO', $out );

		$product->set_review_count( 4 );
		$this->assertSame( $tabs, $wc->reviews_tab_intro( $tabs ) );
	}

	/**
	 * Another product's flag is not this product's news.
	 */
	public function test_added_panel_stays_off_a_product_that_was_not_added(): void {
		Functions\when( 'get_option' )->justReturn( array( 'zirafa' => 42 ) );
		Functions\when( 'wc_get_product' )->justReturn( new \WC_Product( 'Žirafa', '790', true, 42 ) );

		$wc = new WooCommerce( 'cosypaw', new Catalog() );

		$_GET['cosypaw-added'] = '99';
		ob_start();
		$wc->added_panel();
		$out = (string) ob_get_clean();
		unset( $_GET['cosypaw-added'] );

		$this->assertSame( '', $out );
	}

	/**
	 * The flag rides back on the redirect WooCommerce was already making — and
	 * never over a shop that sends its customers to the cart instead.
	 */
	public function test_add_to_cart_redirect_carries_the_flag_without_overruling_the_shop(): void {
		Functions\when( 'get_option' )->justReturn( array( 'zirafa' => 42 ) );

		$wc = new WooCommerce( 'cosypaw', new Catalog() );

		$_REQUEST['add-to-cart'] = '42';
		$flagged                 = $wc->add_to_cart_redirect( '' );
		$settled                 = $wc->add_to_cart_redirect( 'http://example.test/korpa/' );
		unset( $_REQUEST['add-to-cart'] );

		$this->assertStringContainsString( 'cosypaw-added=42', $flagged );
		$this->assertSame( 'http://example.test/korpa/', $settled );
	}

	/**
	 * A package is already sold as a package, and anything the shop added by
	 * hand has no motif to carry — neither gets the route.
	 */
	public function test_bundle_cta_stays_off_an_unmapped_product(): void {
		Functions\when( 'get_option' )->justReturn( array( 'zirafa' => 42 ) );
		Functions\when( 'wc_get_product' )->justReturn( new \WC_Product( 'Trio', '2190', true, 900 ) );

		$wc = new WooCommerce( 'cosypaw', new Catalog() );

		ob_start();
		$wc->bundle_cta();

		$this->assertSame( '', (string) ob_get_clean() );
	}

	/**
	 * The shared facts are printed under every seeded product, so the written
	 * description never has to repeat them twenty times.
	 */
	public function test_product_specs_print_the_shared_facts(): void {
		Functions\when( 'get_option' )->justReturn( array( 'zirafa' => 42 ) );
		Functions\when( 'wc_get_product' )->justReturn( new \WC_Product( 'Žirafa', '790', true, 42 ) );

		$wc = new WooCommerce( 'cosypaw', new Catalog() );

		ob_start();
		$wc->product_specs();
		$out = (string) ob_get_clean();

		$this->assertStringContainsString( 'cosypaw-specs', $out );
		$this->assertStringContainsString( 'Materijal', $out );
		$this->assertStringContainsString( 'Održavanje', $out );
	}

	/**
	 * Nothing the shop added by hand gets the theme's spec list bolted onto it.
	 */
	public function test_product_specs_stay_off_a_product_we_did_not_seed(): void {
		Functions\when( 'get_option' )->justReturn( array( 'zirafa' => 42 ) );
		Functions\when( 'wc_get_product' )->justReturn( new \WC_Product( 'Nešto drugo', '500', true, 4242 ) );

		$wc = new WooCommerce( 'cosypaw', new Catalog() );

		ob_start();
		$wc->product_specs();

		$this->assertSame( '', (string) ob_get_clean() );
	}

	/**
	 * An English or Russian visitor reads the override typed on the product
	 * screen; an empty override leaves the Serbian excerpt alone.
	 */
	public function test_short_description_prefers_the_per_locale_override(): void {
		Functions\when( 'get_option' )->justReturn( array( 'zirafa' => 42 ) );
		Functions\when( 'wc_get_product' )->justReturn( new \WC_Product( 'Žirafa', '790', true, 42 ) );
		Functions\when( 'determine_locale' )->justReturn( 'en_US' );
		Functions\when( 'get_post_meta' )->alias(
			static fn( $id, $key ) => '_cosypaw_desc_en_US' === $key ? 'A long-necked friend.' : ''
		);

		$wc = new WooCommerce( 'cosypaw', new Catalog() );

		$this->assertSame(
			'A long-necked friend.',
			$wc->translate_short_description( 'Žirafa duga vrata.' )
		);
	}

	/**
	 * A towel published in wp-admin under the towel category is written into
	 * the product map, under its slug, so the whole site picks it up.
	 */
	public function test_register_towel_maps_a_published_towel_under_its_slug(): void {
		$written = null;
		Functions\when( 'get_option' )->alias(
			static fn( $key, $default = false ) => WooCommerce::PRODUCT_MAP_OPTION === $key ? array( 'zirafa' => 16 ) : array( 'duo' => 35 )
		);
		Functions\when( 'has_term' )->justReturn( true );
		Functions\when( 'get_post_field' )->justReturn( 'peskiric-konjic' );
		Functions\when( 'sanitize_title' )->returnArg();
		Functions\when( 'update_option' )->alias(
			static function ( $key, $value ) use ( &$written ) {
				$written = $value;
				return true;
			}
		);

		( new WooCommerce( 'cosypaw', new Catalog() ) )->register_towel( 108 );

		$this->assertSame( array( 'zirafa' => 16, 'konjic' => 108 ), $written );
	}

	/**
	 * A second towel named after a motif the theme already ships must not take
	 * over that motif's id, or its orders would start naming the wrong towel.
	 */
	public function test_register_towel_suffixes_an_id_the_theme_already_uses(): void {
		$written = null;
		Functions\when( 'get_option' )->justReturn( array() );
		Functions\when( 'has_term' )->justReturn( true );
		Functions\when( 'get_post_field' )->justReturn( 'peskiric-panda' );
		Functions\when( 'sanitize_title' )->returnArg();
		Functions\when( 'update_option' )->alias(
			static function ( $key, $value ) use ( &$written ) {
				$written = $value;
				return true;
			}
		);

		( new WooCommerce( 'cosypaw', new Catalog() ) )->register_towel( 107 );

		$this->assertSame( array( 'panda-107' => 107 ), $written );
	}

	/**
	 * Drafts, other categories, packages and towels already mapped leave the
	 * map untouched.
	 */
	public function test_register_towel_leaves_everything_else_alone(): void {
		Functions\when( 'get_option' )->alias(
			static fn( $key, $default = false ) => WooCommerce::PRODUCT_MAP_OPTION === $key ? array( 'zirafa' => 16 ) : array( 'duo' => 35 )
		);
		Functions\when( 'get_post_field' )->justReturn( 'x' );
		Functions\when( 'sanitize_title' )->returnArg();
		Functions\expect( 'update_option' )->never();

		$wc = new WooCommerce( 'cosypaw', new Catalog() );

		Functions\when( 'has_term' )->justReturn( false );
		$wc->register_towel( 200 );

		Functions\when( 'has_term' )->justReturn( true );
		$wc->register_towel( 16 );
		$wc->register_towel( 35 );

		Functions\when( 'get_post_status' )->justReturn( 'draft' );
		$wc->register_towel( 201 );

		$this->addToAssertionCount( 1 );
	}

	/**
	 * A mapped towel the theme has no row for gets one, pictured from the
	 * sizes WordPress generated, with the real widths for the srcset.
	 */
	public function test_append_shop_motifs_builds_a_row_from_the_media_library(): void {
		Functions\when( 'get_option' )->justReturn( array( 'zirafa' => 16, 'konjic' => 108 ) );
		$product           = new \WC_Product( 'Konjić', '790', true, 108 );
		$product->image_id = 104;
		Functions\when( 'wc_get_product' )->justReturn( $product );
		Functions\when( 'wp_get_attachment_image_src' )->alias(
			static function ( $id, $size ) {
				$widths = array(
					'full'                  => 1086,
					'medium_large'          => 768,
					'woocommerce_single'    => 600,
					'woocommerce_thumbnail' => 300,
					'thumbnail'             => 150,
				);
				return array( 'http://example.test/Konjic-' . $size . '.webp', $widths[ $size ], 0 );
			}
		);

		$wc  = new WooCommerce( 'cosypaw', new Catalog() );
		$out = $wc->append_shop_motifs( array( array( 'id' => 'zirafa', 'name' => 'Žirafa' ) ) );

		$this->assertCount( 2, $out );
		$this->assertSame( 'konjic', $out[1]['id'] );
		$this->assertSame( 'Konjić', $out[1]['name'] );
		$this->assertSame( 'shop', $out[1]['source'] );
		$this->assertSame( 'http://example.test/Konjic-woocommerce_single.webp', $out[1]['image_md'] );
		$this->assertSame( 'http://example.test/Konjic-thumbnail.webp', $out[1]['image_xs'] );
		$this->assertSame(
			'http://example.test/Konjic-woocommerce_single.webp 600w, http://example.test/Konjic-medium_large.webp 768w',
			\Theme\Assets::motif_srcset( $out[1] )
		);
	}

	/**
	 * The theme's own motifs keep their pre-cut 600/900 pair.
	 */
	public function test_motif_srcset_keeps_the_theme_widths(): void {
		$this->assertSame(
			'a-md.avif 600w, a-lg.avif 900w',
			\Theme\Assets::motif_srcset( array( 'image_md' => 'a-md.avif', 'image_lg' => 'a-lg.avif' ) )
		);
	}
}
