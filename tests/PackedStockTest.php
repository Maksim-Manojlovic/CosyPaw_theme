<?php
/**
 * Unit tests for stock of what rides packed inside an order line.
 *
 * @package CosyPaw\Tests
 */

declare(strict_types=1);

namespace Theme\Tests;

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;
use Theme\BlackFriday;
use Theme\GiftBundlePicker;
use Theme\PackedStock;
use Theme\WooCommerce;

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

require_once __DIR__ . '/stubs.php';
require_once dirname( __DIR__ ) . '/inc/Stock.php';
require_once dirname( __DIR__ ) . '/inc/PackedStock.php';
require_once dirname( __DIR__ ) . '/inc/Catalog.php';
require_once dirname( __DIR__ ) . '/inc/WooCommerce.php';
require_once dirname( __DIR__ ) . '/inc/ProductLine.php';
require_once dirname( __DIR__ ) . '/inc/Cloths.php';
require_once dirname( __DIR__ ) . '/inc/Pillows.php';
require_once dirname( __DIR__ ) . '/inc/LongTowels.php';
require_once dirname( __DIR__ ) . '/inc/GiftBundles.php';
require_once dirname( __DIR__ ) . '/inc/GiftBundlePicker.php';
require_once dirname( __DIR__ ) . '/inc/BlackFriday.php';

/**
 * A product that keeps a stock count; null stock means it keeps none.
 */
final class PackedStockProduct extends \WC_Product {

	public ?int $stock;

	public bool $backorders = false;

	public function __construct( string $name, int $id, ?int $stock ) {
		parent::__construct( $name, '790', true, $id );
		$this->stock    = $stock;
		$this->in_stock = null === $stock || $stock > 0;
	}

	public function managing_stock(): bool {
		return null !== $this->stock;
	}

	public function get_stock_quantity(): ?int {
		return $this->stock;
	}

	public function backorders_allowed(): bool {
		return $this->backorders;
	}

	public function get_status(): string {
		return 'publish';
	}
}

/**
 * One order line with meta that can be written and saved.
 */
final class PackedStockLine {

	/** @var array<string,mixed> */
	public array $meta;

	public int $qty;

	public int $saves = 0;

	public function __construct( array $meta, int $qty = 1 ) {
		$this->meta = $meta;
		$this->qty  = $qty;
	}

	public function get_meta( string $key, bool $single = true ) {
		unset( $single );
		return $this->meta[ $key ] ?? '';
	}

	public function get_quantity(): int {
		return $this->qty;
	}

	public function update_meta_data( string $key, $value ): void {
		$this->meta[ $key ] = $value;
	}

	public function delete_meta_data( string $key ): void {
		unset( $this->meta[ $key ] );
	}

	public function save(): void {
		++$this->saves;
	}
}

/**
 * An order: its lines, and the notes added to it.
 */
final class PackedStockOrder {

	/** @var string[] */
	public array $notes = array();

	/** @var array<int,PackedStockLine> */
	private array $items;

	public function __construct( array $items ) {
		$this->items = $items;
	}

	public function get_items(): array {
		return $this->items;
	}

	public function add_order_note( string $note ): void {
		$this->notes[] = $note;
	}
}

final class PackedStockTest extends TestCase {

	/** @var array<int,PackedStockProduct> */
	private array $products = array();

	/** @var array<int,array{0:string,1:string}> */
	private array $notices = array();

	/** @var array<int,array<int,array{product:object,from:int,to:int}>> */
	private array $notified = array();

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();

		$this->notices  = array();
		$this->notified = array();

		// Sunđer Bob has one left, the Sova four; the Zeka keeps no count.
		$this->products = array(
			132 => new PackedStockProduct( 'Sunđer Bob Kockalone', 132, 1 ),
			140 => new PackedStockProduct( 'Sova', 140, 4 ),
			150 => new PackedStockProduct( 'Zeka', 150, null ),
		);

		Functions\stubTranslationFunctions();
		Functions\stubs(
			array(
				'add_action' => true,
				'add_filter' => true,
			)
		);
		Functions\when( 'apply_filters' )->returnArg( 2 );
		Functions\when( 'get_option' )->alias(
			static fn( string $name, $fallback = false ) => WooCommerce::PRODUCT_MAP_OPTION === $name
				? array(
					'sundjer-bob' => 132,
					'sova'        => 140,
					'zeka'        => 150,
				)
				: ( WooCommerce::PACKAGE_MAP_OPTION === $name ? array( 'solo' => 34, 'duo' => 35 ) : $fallback )
		);
		Functions\when( 'wc_get_product' )->alias( fn( int $id ) => $this->products[ $id ] ?? null );
		Functions\when( 'wc_update_product_stock' )->alias(
			static function ( PackedStockProduct $product, int $qty, string $op ): int {
				$product->stock += 'decrease' === $op ? -$qty : $qty;
				return $product->stock;
			}
		);
		Functions\when( 'wc_trigger_stock_change_notifications' )->alias(
			function ( $order, array $changes ): void {
				unset( $order );
				$this->notified[] = $changes;
			}
		);
		Functions\when( 'wc_add_notice' )->alias(
			function ( string $message, string $type = 'success' ): void {
				$this->notices[] = array( $message, $type );
			}
		);
	}

	protected function tearDown(): void {
		unset( $_REQUEST['cosypaw_motifs'] );
		Monkey\tearDown();
		parent::tearDown();
	}

	/**
	 * A gift line that already carries a stray copy of the towels — a cart
	 * or an order from before the fix — takes nothing off the shelf and
	 * counts nothing in the cart.
	 *
	 * @return void
	 */
	public function test_a_gift_line_never_counts_the_towels(): void {
		$package = new PackedStockLine( array( PackedStock::MOTIFS_KEY => 'sova' ) );
		$gift    = new PackedStockLine(
			array(
				PackedStock::MOTIFS_KEY => 'sova',
				BlackFriday::ORDER_META => 'cloths:1',
			)
		);

		( new PackedStock() )->reduce( new PackedStockOrder( array( $package, $gift ) ) );

		$this->assertSame( 3, $this->products[140]->stock );
		$this->assertArrayNotHasKey( PackedStock::REDUCED_META, $gift->meta );

		$this->products[140]->stock = 1;
		$cart                       = new \WC_Cart(
			array(
				array(
					'product_id'            => 35,
					'quantity'              => 1,
					PackedStock::MOTIFS_KEY => 'sova',
				),
				array(
					'product_id'            => 61,
					'quantity'              => 1,
					PackedStock::MOTIFS_KEY => 'sova',
					BlackFriday::ITEM_KEY   => 'cloths:1',
				),
			)
		);
		Functions\when( 'WC' )->justReturn( (object) array( 'cart' => $cart ) );

		( new PackedStock() )->check_cart();

		$this->assertSame( array(), $this->notices );
	}

	/**
	 * A builder package and a gift bundle are read down to their products,
	 * times the line's quantity; unknown motifs are dropped.
	 *
	 * @return void
	 */
	public function test_a_line_is_read_down_to_its_products(): void {
		$this->assertSame( array( 132 => 2, 140 => 4 ), PackedStock::packed( 'sundjer-bob,sova,sova,nepoznat', '', 2 ) );
		$this->assertSame( array( 140 => 1 ), PackedStock::packed( '', 'towel:sova', 1 ) );
		$this->assertSame( array(), PackedStock::packed( '', '', 3 ) );
	}

	/**
	 * The 2+1 package that sold the last Sunđer Bob takes it off the shelf,
	 * with the Sova; the Zeka keeps no count and is left alone. WooCommerce
	 * is handed the changes for its note and emails.
	 *
	 * @return void
	 */
	public function test_an_order_takes_its_packed_towels_off_the_shelf(): void {
		$line  = new PackedStockLine( array( PackedStock::MOTIFS_KEY => 'sundjer-bob,sova,zeka' ) );
		$order = new PackedStockOrder( array( $line ) );

		( new PackedStock() )->reduce( $order );

		$this->assertSame( 0, $this->products[132]->stock );
		$this->assertSame( 3, $this->products[140]->stock );
		$this->assertNull( $this->products[150]->stock );
		$this->assertSame( array( 132 => 1, 140 => 1 ), $line->meta[ PackedStock::REDUCED_META ] );
		$this->assertSame( 1, $line->saves );

		$this->assertCount( 1, $this->notified );
		$this->assertSame( array( 1, 0 ), array( $this->notified[0][0]['from'], $this->notified[0][0]['to'] ) );
		$this->assertSame( array( 4, 3 ), array( $this->notified[0][1]['from'], $this->notified[0][1]['to'] ) );
	}

	/**
	 * A gift bundle's parts are reduced the same way.
	 *
	 * @return void
	 */
	public function test_a_gift_bundle_takes_its_parts_off_the_shelf(): void {
		$line = new PackedStockLine( array( GiftBundlePicker::ITEM_KEY => 'towel:sova' ), 2 );

		( new PackedStock() )->reduce( new PackedStockOrder( array( $line ) ) );

		$this->assertSame( 2, $this->products[140]->stock );
	}

	/**
	 * A second reduce of the same order takes nothing twice.
	 *
	 * @return void
	 */
	public function test_an_order_is_reduced_once(): void {
		$order = new PackedStockOrder( array( new PackedStockLine( array( PackedStock::MOTIFS_KEY => 'sova' ) ) ) );
		$stock = new PackedStock();

		$stock->reduce( $order );
		$stock->reduce( $order );

		$this->assertSame( 3, $this->products[140]->stock );
		$this->assertCount( 1, $this->notified );
	}

	/**
	 * A cancelled order gives back exactly what was taken, and says so; a
	 * second restore gives nothing more.
	 *
	 * @return void
	 */
	public function test_a_cancelled_order_puts_the_towels_back(): void {
		$line  = new PackedStockLine( array( PackedStock::MOTIFS_KEY => 'sundjer-bob,sova' ) );
		$order = new PackedStockOrder( array( $line ) );
		$stock = new PackedStock();

		$stock->reduce( $order );
		$stock->restore( $order );
		$stock->restore( $order );

		$this->assertSame( 1, $this->products[132]->stock );
		$this->assertSame( 4, $this->products[140]->stock );
		$this->assertArrayNotHasKey( PackedStock::REDUCED_META, $line->meta );
		$this->assertCount( 1, $order->notes );
		$this->assertStringContainsString( 'Sunđer Bob Kockalone 0→1', $order->notes[0] );
	}

	/**
	 * A line with nothing packed in it is WooCommerce's alone.
	 *
	 * @return void
	 */
	public function test_a_plain_line_is_left_to_woocommerce(): void {
		$line  = new PackedStockLine( array() );
		$order = new PackedStockOrder( array( $line ) );

		( new PackedStock() )->reduce( $order );

		$this->assertSame( 4, $this->products[140]->stock );
		$this->assertSame( 0, $line->saves );
		$this->assertSame( array(), $this->notified );
		$this->assertSame( array(), $order->notes );
	}

	/**
	 * The last Sunđer Bob packed and another bought on its own is one too
	 * many: the cart says how many are left.
	 *
	 * @return void
	 */
	public function test_a_cart_wanting_more_than_the_shelf_is_stopped(): void {
		$cart = new \WC_Cart(
			array(
				array(
					'product_id'               => 900,
					'quantity'                 => 1,
					PackedStock::MOTIFS_KEY    => 'sundjer-bob,sova,sova',
				),
				array(
					'product_id' => 132,
					'quantity'   => 1,
				),
			)
		);
		Functions\when( 'WC' )->justReturn( (object) array( 'cart' => $cart ) );

		( new PackedStock() )->check_cart();

		$this->assertCount( 1, $this->notices );
		$this->assertSame( 'error', $this->notices[0][1] );
		$this->assertStringContainsString( 'Sunđer Bob Kockalone', $this->notices[0][0] );
		$this->assertStringContainsString( '1 kom.', $this->notices[0][0] );
		$this->assertStringContainsString( 'je 2', $this->notices[0][0] );
	}

	/**
	 * Within stock, sold out outright (Stock names that), on backorder, or
	 * keeping no count: the cart passes without a word from here.
	 *
	 * @return void
	 */
	public function test_a_cart_within_stock_passes(): void {
		$this->products[132]->stock    = 0;
		$this->products[132]->in_stock = false;
		$this->products[140]->stock      = 1;
		$this->products[140]->backorders = true;

		$cart = new \WC_Cart(
			array(
				array(
					'product_id'            => 900,
					'quantity'              => 2,
					PackedStock::MOTIFS_KEY => 'sundjer-bob,sova,zeka',
				),
			)
		);
		Functions\when( 'WC' )->justReturn( (object) array( 'cart' => $cart ) );

		( new PackedStock() )->check_cart();

		$this->assertSame( array(), $this->notices );
	}
}
