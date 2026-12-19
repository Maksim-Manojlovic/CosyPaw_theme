<?php
/**
 * Unit tests for what "out of stock" does to the cart.
 *
 * @package CosyPaw\Tests
 */

declare(strict_types=1);

namespace Theme\Tests;

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;
use Theme\Catalog;
use Theme\Stock;

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

require_once __DIR__ . '/stubs.php';
require_once dirname( __DIR__ ) . '/inc/Stock.php';
require_once dirname( __DIR__ ) . '/inc/Catalog.php';
require_once dirname( __DIR__ ) . '/inc/ProductLine.php';
require_once dirname( __DIR__ ) . '/inc/Cloths.php';
require_once dirname( __DIR__ ) . '/inc/Pillows.php';
require_once dirname( __DIR__ ) . '/inc/LongTowels.php';
require_once dirname( __DIR__ ) . '/inc/GiftBundles.php';
require_once dirname( __DIR__ ) . '/inc/GiftBundlePicker.php';

final class StockTest extends TestCase {

	/**
	 * Notices added, [message, type].
	 *
	 * @var array<int,array{0:string,1:string}>
	 */
	private array $notices = array();

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();

		$this->notices = array();
		unset( $_REQUEST['cosypaw_motifs'] );

		Functions\stubTranslationFunctions();
		Functions\stubEscapeFunctions();
		Functions\when( 'wp_unslash' )->returnArg();
		Functions\when( 'sanitize_text_field' )->alias( static fn( $value ) => trim( (string) $value ) );
		Functions\when( 'get_template_directory_uri' )->justReturn( 'https://cosypaw.test/theme' );
		Functions\stubs(
			array(
				'add_action' => true,
				'add_filter' => true,
			)
		);
		Functions\when( 'wc_add_notice' )->alias(
			function ( string $message, string $type = 'success' ): void {
				$this->notices[] = array( $message, $type );
			}
		);

		// The Sova is out of stock in wp-admin; every other motif is in.
		Functions\when( 'apply_filters' )->alias(
			static function ( string $hook, $value = null ) {
				if ( 'cosypaw_catalog_products' === $hook ) {
					foreach ( $value as &$motif ) {
						$motif['available'] = true;
						$motif['sold_out']  = 'sova' === $motif['id'];
					}
					unset( $motif );
				}

				return $value;
			}
		);
	}

	protected function tearDown(): void {
		unset( $_REQUEST['cosypaw_motifs'] );
		Monkey\tearDown();
		parent::tearDown();
	}

	/**
	 * Sold out is WooCommerce's stock status, and only that.
	 *
	 * @return void
	 */
	public function test_sold_out_reads_the_stock_status(): void {
		$product = new \WC_Product();
		$this->assertFalse( Stock::sold_out( $product ) );

		$product->in_stock = false;
		$this->assertTrue( Stock::sold_out( $product ) );

		$this->assertFalse( Stock::sold_out( null ) );
	}

	/**
	 * A package from the builder is refused when a towel in it is sold out,
	 * with the towel named — the package product itself is in stock.
	 *
	 * @return void
	 */
	public function test_a_package_with_a_sold_out_towel_is_refused(): void {
		$stock = new Stock( new Catalog() );

		$_REQUEST['cosypaw_motifs'] = 'zeka,sova,zeka';
		$this->assertFalse( $stock->validate_motifs( true, 900 ) );
		$this->assertCount( 1, $this->notices );
		$this->assertSame( 'error', $this->notices[0][1] );
		$this->assertStringContainsString( 'Sova', $this->notices[0][0] );
	}

	/**
	 * Towels in stock, or an add with no towels at all, pass untouched; an
	 * add already refused stays refused without a second notice.
	 *
	 * @return void
	 */
	public function test_a_package_in_stock_passes(): void {
		$stock = new Stock( new Catalog() );

		$_REQUEST['cosypaw_motifs'] = 'zeka,pingvin';
		$this->assertTrue( $stock->validate_motifs( true, 900 ) );

		unset( $_REQUEST['cosypaw_motifs'] );
		$this->assertTrue( $stock->validate_motifs( true, 900 ) );

		$_REQUEST['cosypaw_motifs'] = 'sova';
		$this->assertFalse( $stock->validate_motifs( false, 900 ) );

		$this->assertSame( array(), $this->notices );
	}

	/**
	 * A cart that already holds a package with a towel that has since sold
	 * out cannot check out: the line is named.
	 *
	 * @return void
	 */
	public function test_a_cart_holding_a_sold_out_towel_is_stopped(): void {
		$cart = new \WC_Cart(
			array(
				array(
					'cosypaw_motifs' => 'zeka,sova,pingvin',
					'data'           => new \WC_Product( 'Paket 3 kom' ),
				),
				array(
					'cosypaw_motifs' => 'zeka',
					'data'           => new \WC_Product( 'Single' ),
				),
			)
		);
		Functions\when( 'WC' )->justReturn( (object) array( 'cart' => $cart ) );

		( new Stock( new Catalog() ) )->check_cart();

		$this->assertCount( 1, $this->notices );
		$this->assertSame( 'error', $this->notices[0][1] );
		$this->assertStringContainsString( 'Sova', $this->notices[0][0] );
		$this->assertStringContainsString( 'Paket 3 kom', $this->notices[0][0] );
	}

	/**
	 * "Rasprodato" stands in for WooCommerce's own out-of-stock wording.
	 *
	 * @return void
	 */
	public function test_availability_says_rasprodato(): void {
		$stock   = new Stock( new Catalog() );
		$product = new \WC_Product();

		$this->assertSame( 'Na stanju', $stock->availability_text( 'Na stanju', $product ) );

		$product->in_stock = false;
		$this->assertSame( 'Rasprodato', $stock->availability_text( 'Nema na lageru', $product ) );
	}

	/**
	 * A variable product with the given variations, each [purchasable, in stock].
	 *
	 * @param array<int,array{0:bool,1:bool}> $variations Variations by id.
	 * @param bool                            $in_stock   The parent's own status.
	 * @return \WC_Product
	 */
	private function variable( array $variations, bool $in_stock = true ): \WC_Product {
		$products = array();
		foreach ( $variations as $id => $flags ) {
			$products[ $id ]           = new \WC_Product( "v$id", '4490', $flags[0], $id );
			$products[ $id ]->in_stock = $flags[1];
		}
		Functions\when( 'wc_get_product' )->alias( static fn( $id ) => $products[ (int) $id ] ?? false );

		$parent = new class( 'Dugonja', '4490', true, 40 ) extends \WC_Product {
			/** @var array<int,int> */
			public array $children = array();

			public function is_type( $type ): bool {
				return 'variable' === $type;
			}

			public function get_children(): array {
				return $this->children;
			}
		};

		$parent->children = array_keys( $variations );
		$parent->in_stock = $in_stock;

		return $parent;
	}

	/**
	 * A variable product is sold out when it says so itself, or when every
	 * variation that could be bought is; one left is enough to sell.
	 *
	 * @return void
	 */
	public function test_a_variable_product_is_sold_out_with_its_last_variation(): void {
		$this->assertTrue( Stock::all_sold_out( $this->variable( array( 41 => array( true, true ) ), false ) ) );
		$this->assertTrue( Stock::all_sold_out( $this->variable( array( 41 => array( true, false ), 42 => array( true, false ) ) ) ) );
		// One that cannot be bought at all does not count as left.
		$this->assertTrue( Stock::all_sold_out( $this->variable( array( 41 => array( true, false ), 42 => array( false, true ) ) ) ) );

		$this->assertFalse( Stock::all_sold_out( $this->variable( array( 41 => array( true, false ), 42 => array( true, true ) ) ) ) );
		$this->assertFalse( Stock::all_sold_out( $this->variable( array() ) ) );
		$this->assertFalse( Stock::all_sold_out( new \WC_Product() ) );
		$this->assertFalse( Stock::all_sold_out( null ) );
	}

	/**
	 * The page of a sold-out variable product says "Rasprodato" before
	 * anything is picked, has no button, and does not say it again for the
	 * variation picked.
	 *
	 * @return void
	 */
	public function test_a_sold_out_variable_page_says_so_at_once(): void {
		global $product;
		$stock   = new Stock( new Catalog() );
		$product = $this->variable( array( 41 => array( true, false ) ), false );

		Functions\expect( 'remove_action' )
			->once()
			->with( 'woocommerce_single_variation', 'woocommerce_single_variation_add_to_cart_button', 20 );

		ob_start();
		$stock->variations_notice();
		$this->assertSame( '<p class="stock out-of-stock">Rasprodato</p>', ob_get_clean() );

		$data = array( 'availability_html' => '<p class="stock out-of-stock">Rasprodato</p>' );
		$this->assertSame( '', $stock->variation_data( $data, $product )['availability_html'] );

		$product = null;
	}

	/**
	 * With a variation left the form is WooCommerce's own, and a sold-out
	 * variation says so when it is picked.
	 *
	 * @return void
	 */
	public function test_a_variable_page_with_one_left_is_untouched(): void {
		global $product;
		$stock   = new Stock( new Catalog() );
		$product = $this->variable( array( 41 => array( true, false ), 42 => array( true, true ) ) );

		Functions\expect( 'remove_action' )->never();

		ob_start();
		$stock->variations_notice();
		$this->assertSame( '', ob_get_clean() );

		$data = array( 'availability_html' => '<p class="stock out-of-stock">Rasprodato</p>' );
		$this->assertSame( $data, $stock->variation_data( $data, $product ) );

		$product = null;
	}
}
