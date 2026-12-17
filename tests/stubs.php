<?php
/**
 * Global-namespace class stubs for the unit tests.
 *
 * Brain\Monkey covers WordPress *functions*; the theme also type-checks against
 * a couple of WooCommerce classes, which do not exist without a WooCommerce
 * install. Only the members the theme actually calls are defined here.
 *
 * Lives outside *Test.php so PHPUnit does not treat it as a test case.
 *
 * @package CosyPaw\Tests
 */

declare(strict_types=1);

if ( ! class_exists( 'WP_Post' ) ) {
	/**
	 * Minimal WP_Post: an id and a status. Same shape as ClothsTest's,
	 * whichever loads first.
	 */
	class WP_Post {
		public int $ID;

		public string $post_status = 'publish';

		public function __construct( int $id ) {
			$this->ID = $id;
		}
	}
}

if ( ! class_exists( 'WC_Product' ) ) {
	/**
	 * Minimal stand-in for WooCommerce's product class.
	 */
	class WC_Product {

		/**
		 * Product name.
		 *
		 * @var string
		 */
		private string $name;

		/**
		 * Selling price.
		 *
		 * @var string
		 */
		private string $price;

		/**
		 * Whether the product can be bought.
		 *
		 * @var bool
		 */
		private bool $purchasable;

		/**
		 * Product ID.
		 *
		 * @var int
		 */
		private int $id;

		/**
		 * Approved reviews on this product.
		 *
		 * @var int
		 */
		private int $review_count = 0;

		/**
		 * Constructor.
		 *
		 * @param string $name        Product name.
		 * @param string $price       Selling price.
		 * @param bool   $purchasable Purchasable flag.
		 * @param int    $id          Product ID.
		 */
		public function __construct( string $name = 'Žirafa', string $price = '790', bool $purchasable = true, int $id = 0 ) {
			$this->name        = $name;
			$this->price       = $price;
			$this->purchasable = $purchasable;
			$this->id          = $id;
		}

		/**
		 * Product ID.
		 *
		 * @return int
		 */
		public function get_id(): int {
			return $this->id;
		}

		/**
		 * Product name.
		 *
		 * @return string
		 */
		public function get_name(): string {
			return $this->name;
		}

		/**
		 * Selling price.
		 *
		 * @return string
		 */
		public function get_price(): string {
			return $this->price;
		}

		/**
		 * Change the selling price for this instance only, as a cart line's
		 * product copy is repriced.
		 *
		 * @param string|int|float $price New price.
		 * @return void
		 */
		public function set_price( $price ): void {
			$this->price = (string) $price;
		}

		/**
		 * Whether the product can be bought.
		 *
		 * @return bool
		 */
		public function is_purchasable(): bool {
			return $this->purchasable;
		}

		/**
		 * Whether the product is in stock; a test that sells out sets it false.
		 *
		 * @var bool
		 */
		public bool $in_stock = true;

		/**
		 * Whether the product is in stock.
		 *
		 * @return bool
		 */
		public function is_in_stock(): bool {
			return $this->in_stock;
		}

		/**
		 * Featured image attachment ID.
		 *
		 * @var int
		 */
		public int $image_id = 0;

		/**
		 * Featured image attachment ID.
		 *
		 * @return int
		 */
		public function get_image_id(): int {
			return $this->image_id;
		}

		/**
		 * How many approved reviews the product carries.
		 *
		 * @return int
		 */
		public function get_review_count(): int {
			return $this->review_count;
		}

		/**
		 * Set the review count for a test that turns on it.
		 *
		 * @param int $count Reviews.
		 * @return void
		 */
		public function set_review_count( int $count ): void {
			$this->review_count = $count;
		}
	}
}

if ( ! class_exists( 'WC_Cart' ) ) {
	/**
	 * Minimal stand-in for WooCommerce's cart, recording the fees added to it.
	 */
	class WC_Cart {

		/**
		 * Cart lines, in WooCommerce's shape.
		 *
		 * @var array<int,array<string,mixed>>
		 */
		private array $contents;

		/**
		 * Fees booked by add_fee(), newest last.
		 *
		 * @var array<int,array{name:string,amount:float,taxable:bool}>
		 */
		public array $fees = array();

		/**
		 * Lines removed this session, in WooCommerce's shape.
		 *
		 * @var array<string,array<string,mixed>>
		 */
		public array $removed = array();

		/**
		 * Constructor.
		 *
		 * @param array<int,array<string,mixed>> $contents Cart lines.
		 */
		public function __construct( array $contents = array() ) {
			$this->contents = $contents;
		}

		/**
		 * Lines removed this session, oldest first.
		 *
		 * @return array<string,array<string,mixed>>
		 */
		public function get_removed_cart_contents(): array {
			return $this->removed;
		}

		/**
		 * Cart lines.
		 *
		 * @return array<int,array<string,mixed>>
		 */
		public function get_cart(): array {
			return $this->contents;
		}

		/**
		 * Totals calculations requested of this cart.
		 *
		 * @var int
		 */
		public int $calculations = 0;

		/**
		 * One cart line by key.
		 *
		 * @param string $key Cart item key.
		 * @return array<string,mixed>
		 */
		public function get_cart_item( $key ): array {
			return $this->contents[ $key ] ?? array();
		}

		/**
		 * Add a line the way WooCommerce does: keyed by product and item data,
		 * the product as `data`. A product listed in $variable is refused without a variation, as
		 * WooCommerce refuses a variable product's parent.
		 *
		 * @param int                 $product_id     Product id.
		 * @param int                 $quantity       Quantity.
		 * @param int                 $variation_id   Variation id.
		 * @param array<string,mixed> $variation      Variation attributes.
		 * @param array<string,mixed> $cart_item_data Extra item data.
		 * @return string|false Cart item key, or false when refused.
		 */
		public function add_to_cart( $product_id = 0, $quantity = 1, $variation_id = 0, $variation = array(), $cart_item_data = array() ) {
			if ( in_array( (int) $product_id, $this->variable, true ) && (int) $variation_id < 1 ) {
				return false;
			}

			$key = md5( $product_id . $variation_id . serialize( $cart_item_data ) );

			$this->contents[ $key ] = array_merge(
				$cart_item_data,
				array(
					'key'          => $key,
					'product_id'   => (int) $product_id,
					'variation_id' => (int) $variation_id,
					'variation'    => (array) $variation,
					'quantity'     => (int) $quantity,
					'data'         => new \WC_Product( 'Proizvod ' . $product_id, '399', true, (int) $product_id ),
				)
			);

			return $key;
		}

		/**
		 * Variable products: add_to_cart() refuses them without a variation.
		 *
		 * @var int[]
		 */
		public array $variable = array();

		/**
		 * Remove a line, keeping it in the removed list as WooCommerce does.
		 *
		 * @param string $key Cart item key.
		 * @return bool
		 */
		public function remove_cart_item( $key ): bool {
			if ( ! isset( $this->contents[ $key ] ) ) {
				return false;
			}

			$this->removed[ $key ] = $this->contents[ $key ];
			unset( $this->contents[ $key ] );

			return true;
		}

		/**
		 * Replace the removed list.
		 *
		 * @param array<string,array<string,mixed>> $removed Removed lines.
		 * @return void
		 */
		public function set_removed_cart_contents( array $removed ): void {
			$this->removed = $removed;
		}

		/**
		 * Set a line's quantity.
		 *
		 * @param string $key      Cart item key.
		 * @param int    $quantity Quantity.
		 * @param bool   $refresh  Unused.
		 * @return bool
		 */
		public function set_quantity( $key, $quantity = 1, $refresh = true ): bool {
			unset( $refresh );

			if ( ! isset( $this->contents[ $key ] ) ) {
				return false;
			}

			$this->contents[ $key ]['quantity'] = (int) $quantity;

			return true;
		}

		/**
		 * Count a totals calculation.
		 *
		 * @return void
		 */
		public function calculate_totals(): void {
			++$this->calculations;
		}

		/**
		 * A line's subtotal, formatted.
		 *
		 * @param \WC_Product $product  Product.
		 * @param int         $quantity Quantity.
		 * @return string
		 */
		public function get_product_subtotal( $product, $quantity ): string {
			return wc_price( (float) $product->get_price() * (int) $quantity );
		}

		/**
		 * The fees booked, as WooCommerce's fee objects.
		 *
		 * @return array<int,object>
		 */
		public function get_fees(): array {
			return array_map(
				static fn( array $fee ): object => (object) array(
					'name'   => $fee['name'],
					'amount' => $fee['amount'],
					'total'  => $fee['amount'],
				),
				$this->fees
			);
		}

		/**
		 * A hash of the contents.
		 *
		 * @return string
		 */
		public function get_cart_hash(): string {
			return md5( implode( ',', array_keys( $this->contents ) ) );
		}

		/**
		 * Record a fee.
		 *
		 * @param string $name    Fee label.
		 * @param float  $amount  Fee amount (negative for a discount).
		 * @param bool   $taxable Whether the fee is taxed.
		 * @return void
		 */
		public function add_fee( string $name, float $amount, bool $taxable = false ): void {
			$this->fees[] = array(
				'name'    => $name,
				'amount'  => (float) $amount,
				'taxable' => $taxable,
			);
		}

		/**
		 * Whether the cart holds nothing at all.
		 *
		 * @return bool
		 */
		public function is_empty(): bool {
			return array() === $this->contents;
		}

		/**
		 * Total quantity across the cart lines.
		 *
		 * @return int
		 */
		public function get_cart_contents_count(): int {
			$count = 0;
			foreach ( $this->contents as $item ) {
				$count += (int) ( $item['quantity'] ?? 0 );
			}

			return $count;
		}

		/**
		 * Sum of the line prices, fees excluded.
		 *
		 * Fees excluded on purpose: that is what WooCommerce's own
		 * get_cart_contents_total() means, and a stub that quietly folded them in
		 * is exactly what let the cart pill ship quoting the pre-discount price.
		 *
		 * @return float
		 */
		public function get_cart_contents_total(): float {
			$total = 0.0;
			foreach ( $this->contents as $item ) {
				$product = $item['data'] ?? null;
				if ( $product instanceof \WC_Product ) {
					$total += (float) $product->get_price() * (int) ( $item['quantity'] ?? 0 );
				}
			}

			return $total;
		}

		/**
		 * Sum of the fees booked on the cart, negative for a discount.
		 *
		 * @return float
		 */
		public function get_fee_total(): float {
			$total = 0.0;
			foreach ( $this->fees as $fee ) {
				$total += $fee['amount'];
			}

			return $total;
		}

		/**
		 * WooCommerce's cart *contents* total, formatted. Despite the name it
		 * excludes fees — mirrored here so a test cannot pass on a total the real
		 * cart would never produce.
		 *
		 * @return string
		 */
		public function get_cart_total(): string {
			return wc_price( $this->get_cart_contents_total() );
		}

		/**
		 * The number WC_Shipping_Free_Shipping measures its threshold against:
		 * the line items, fees excluded. Kept distinct from the fee-inclusive
		 * totals on purpose — the gap between the two is what
		 * Upsell::cart_shipping_row() exists to explain.
		 *
		 * @return float
		 */
		public function get_displayed_subtotal(): float {
			return $this->get_cart_contents_total();
		}

		/**
		 * Coupon discount. No test drives coupons; free delivery is won by
		 * spending here, never by a code.
		 *
		 * @return float
		 */
		public function get_discount_total(): float {
			return 0.0;
		}

		/**
		 * Every towel is a physical thing in a box.
		 *
		 * @return bool
		 */
		public function needs_shipping(): bool {
			return true;
		}
	}
}

if ( ! class_exists( 'WC_Mock_Shipping_Rate' ) ) {
	/**
	 * One offered shipping rate, identified by the method that produced it.
	 */
	class WC_Mock_Shipping_Rate {

		/**
		 * Shipping method id, e.g. 'free_shipping'.
		 *
		 * @var string
		 */
		private string $method_id;

		/**
		 * Constructor.
		 *
		 * @param string $method_id Shipping method id.
		 */
		public function __construct( string $method_id ) {
			$this->method_id = $method_id;
		}

		/**
		 * Shipping method id.
		 *
		 * @return string
		 */
		public function get_method_id(): string {
			return $this->method_id;
		}
	}
}

if ( ! class_exists( 'WC_Mock_Shipping' ) ) {
	/**
	 * WC()->shipping(), holding the packages a test wants rated.
	 */
	class WC_Mock_Shipping {

		/**
		 * Shipping packages, in WooCommerce's shape.
		 *
		 * @var array<int,array<string,mixed>>
		 */
		public array $packages = array();

		/**
		 * Constructor.
		 *
		 * @param array<int,array<string,mixed>> $packages Shipping packages.
		 */
		public function __construct( array $packages = array() ) {
			$this->packages = $packages;
		}

		/**
		 * Shipping packages.
		 *
		 * @return array<int,array<string,mixed>>
		 */
		public function get_packages(): array {
			return $this->packages;
		}
	}
}

if ( ! class_exists( 'WC_Cache_Helper' ) ) {
	/**
	 * WooCommerce's cache versioning, as far as the theme uses it: the one
	 * call that invalidates every stored package hash.
	 */
	class WC_Cache_Helper {

		/**
		 * Groups whose version this test run has refreshed.
		 *
		 * @var array<int,string>
		 */
		public static array $refreshed = array();

		/**
		 * Read — or, with $refresh, bump — a cache group's version.
		 *
		 * @param string $group   Cache group.
		 * @param bool   $refresh Whether to issue a new version.
		 * @return string
		 */
		public static function get_transient_version( string $group, bool $refresh = false ): string {
			if ( $refresh ) {
				self::$refreshed[] = $group;
			}

			return '1';
		}
	}
}

if ( ! class_exists( 'WC_Shipping_Rate' ) ) {
	/**
	 * One rate WooCommerce offers for a package, in the real class's shape —
	 * CheckoutSetup constructs one itself when a package would otherwise be
	 * left with nothing.
	 */
	class WC_Shipping_Rate {

		/**
		 * Rate id.
		 *
		 * @var string
		 */
		private string $id;

		/**
		 * Label shown to the buyer.
		 *
		 * @var string
		 */
		private string $label;

		/**
		 * Cost.
		 *
		 * @var float
		 */
		private float $cost;

		/**
		 * Shipping method id.
		 *
		 * @var string
		 */
		private string $method_id;

		/**
		 * Constructor, taking WooCommerce's own argument order.
		 *
		 * @param string             $id        Rate id.
		 * @param string             $label     Buyer-facing label.
		 * @param float|int          $cost      Cost.
		 * @param array<int,mixed>   $taxes     Taxes; unused here.
		 * @param string             $method_id Shipping method id.
		 */
		public function __construct( string $id = '', string $label = '', $cost = 0, array $taxes = array(), string $method_id = '' ) {
			unset( $taxes );

			$this->id        = $id;
			$this->label     = $label;
			$this->cost      = (float) $cost;
			$this->method_id = $method_id;
		}

		/**
		 * Rate id.
		 *
		 * @return string
		 */
		public function get_id(): string {
			return $this->id;
		}

		/**
		 * Buyer-facing label.
		 *
		 * @return string
		 */
		public function get_label(): string {
			return $this->label;
		}

		/**
		 * Cost.
		 *
		 * @return float
		 */
		public function get_cost(): float {
			return $this->cost;
		}

		/**
		 * Shipping method id.
		 *
		 * @return string
		 */
		public function get_method_id(): string {
			return $this->method_id;
		}
	}
}

if ( ! class_exists( 'WC_Shipping_Zone' ) ) {
	/**
	 * A shipping zone and the methods attached to it.
	 */
	class WC_Shipping_Zone {

		/**
		 * Attached shipping methods, keyed by instance id.
		 *
		 * @var array<int,object>
		 */
		private array $methods;

		/**
		 * Constructor.
		 *
		 * @param array<int,object> $methods Shipping methods.
		 */
		public function __construct( array $methods = array() ) {
			$this->methods = $methods;
		}

		/**
		 * Attached shipping methods, keyed by instance id as WooCommerce keys
		 * them — CheckoutSetup reads the key to find the settings option.
		 *
		 * @param bool $enabled_only Ignored; the stub holds only enabled ones.
		 * @return array<int,object>
		 */
		public function get_shipping_methods( bool $enabled_only = false ): array {
			unset( $enabled_only );

			return $this->methods;
		}

		/**
		 * The zone's id.
		 *
		 * @return int
		 */
		public function get_id(): int {
			return self::$id;
		}

		/**
		 * Id this stub reports. Static so a test can say which zone was found
		 * without threading it through every construction.
		 *
		 * @var int
		 */
		public static int $id = 7;

		/**
		 * Attach a method, as WC_Shipping_Zone does: the instance row only.
		 * Its settings live in a separate option the caller writes.
		 *
		 * @param string $method_id Shipping method id.
		 * @return int New instance id.
		 */
		public function add_shipping_method( string $method_id ): int {
			$instance_id = count( $this->methods ) + 1;

			$method       = new \stdClass();
			$method->id   = $method_id;
			$this->methods[ $instance_id ] = $method;

			return $instance_id;
		}
	}
}

if ( ! class_exists( 'WC_Shipping_Zones' ) ) {
	/**
	 * Zone registry. A test assigns the zone a package should match; the
	 * default is none, which is the "cannot establish a threshold" case the
	 * theme answers with silence.
	 */
	class WC_Shipping_Zones {

		/**
		 * Zone returned for any package, or null for none.
		 *
		 * @var \WC_Shipping_Zone|null
		 */
		public static $zone = null;

		/**
		 * The zone that would rate this package.
		 *
		 * @param array<string,mixed> $package Shipping package.
		 * @return \WC_Shipping_Zone|null
		 */
		public static function get_zone_matching_package( array $package ) {
			unset( $package );

			return self::$zone;
		}

		/**
		 * Every zone but "rest of the world", in get_zones()' array shape.
		 *
		 * @return array<int,array<string,mixed>>
		 */
		public static function get_zones(): array {
			return null === self::$zone
				? array()
				: array( array( 'shipping_methods' => self::$zone->get_shipping_methods() ) );
		}

		/**
		 * One zone by id. Zone 0 is "rest of the world"; no test configures it.
		 *
		 * @param int $zone_id Zone id.
		 * @return \WC_Shipping_Zone|null
		 */
		public static function get_zone( int $zone_id ) {
			unset( $zone_id );

			return self::$zone;
		}
	}
}

if ( ! class_exists( 'WC_Mock_WC' ) ) {
	/**
	 * WC(): the cart and the shipping engine, as methods rather than
	 * properties, because the theme reaches them through is_callable().
	 */
	class WC_Mock_WC {

		/**
		 * The cart.
		 *
		 * @var \WC_Cart|null
		 */
		public $cart = null;

		/**
		 * The session; none in these tests.
		 *
		 * @var object|null
		 */
		public $session = null;

		/**
		 * The shipping engine.
		 *
		 * @var \WC_Mock_Shipping
		 */
		private \WC_Mock_Shipping $shipping;

		/**
		 * Constructor.
		 *
		 * @param \WC_Cart|null      $cart     The cart.
		 * @param \WC_Mock_Shipping|null $shipping Shipping engine.
		 */
		public function __construct( $cart = null, $shipping = null ) {
			$this->cart     = $cart;
			$this->shipping = $shipping instanceof \WC_Mock_Shipping ? $shipping : new \WC_Mock_Shipping();
		}

		/**
		 * The shipping engine.
		 *
		 * @return \WC_Mock_Shipping
		 */
		public function shipping(): \WC_Mock_Shipping {
			return $this->shipping;
		}
	}
}

if ( ! function_exists( 'wc_price' ) ) {
	/**
	 * Stand-in for WooCommerce's price formatter, in the shop's own format:
	 * de-DE grouping and an RSD suffix, matching Theme\Catalog::format_price().
	 *
	 * @param float $amount Amount.
	 * @return string
	 */
	function wc_price( float $amount ): string {
		return '<span class="woocommerce-Price-amount">' . number_format( $amount, 0, ',', '.' ) . ' RSD</span>';
	}
}

if ( ! class_exists( 'WC_Mock_Order_Item' ) ) {
	/**
	 * One order line. A bundle carries its motif ids in `cosypaw_motifs`; a
	 * single towel carries none and is identified by its product id alone.
	 */
	class WC_Mock_Order_Item {

		/**
		 * Product ID.
		 *
		 * @var int
		 */
		private int $product_id;

		/**
		 * Line-item meta.
		 *
		 * @var array<string,string>
		 */
		private array $meta;

		/**
		 * Constructor.
		 *
		 * @param int                  $product_id Product ID.
		 * @param array<string,string> $meta       Line-item meta.
		 */
		public function __construct( int $product_id, array $meta = array() ) {
			$this->product_id = $product_id;
			$this->meta       = $meta;
		}

		/**
		 * Product ID.
		 *
		 * @return int
		 */
		public function get_product_id(): int {
			return $this->product_id;
		}

		/**
		 * Read one meta value.
		 *
		 * @param string $key Meta key.
		 * @return string
		 */
		public function get_meta( string $key ): string {
			return $this->meta[ $key ] ?? '';
		}
	}
}

if ( ! class_exists( 'WC_Mock_Order' ) ) {
	/**
	 * Minimal stand-in for WC_Order, recording meta writes and saves so a test
	 * can assert that an ask was marked sent exactly once.
	 */
	class WC_Mock_Order {

		/**
		 * Order status.
		 *
		 * @var string
		 */
		private string $status;

		/**
		 * Order meta.
		 *
		 * @var array<string,mixed>
		 */
		private array $meta;

		/**
		 * Line items.
		 *
		 * @var array<int,WC_Mock_Order_Item>
		 */
		private array $items;

		/**
		 * Billing email.
		 *
		 * @var string
		 */
		private string $email;

		/**
		 * Number of save() calls.
		 *
		 * @var int
		 */
		public int $saves = 0;

		/**
		 * Constructor.
		 *
		 * @param string                        $status Order status.
		 * @param array<int,WC_Mock_Order_Item> $items  Line items.
		 * @param array<string,mixed>           $meta   Order meta.
		 * @param string                        $email  Billing email.
		 */
		public function __construct( string $status = 'completed', array $items = array(), array $meta = array(), string $email = 'kupac@example.test' ) {
			$this->status = $status;
			$this->items  = $items;
			$this->meta   = $meta;
			$this->email  = $email;
		}

		/**
		 * Order status.
		 *
		 * @return string
		 */
		public function get_status(): string {
			return $this->status;
		}

		/**
		 * Read one meta value.
		 *
		 * @param string $key Meta key.
		 * @return mixed
		 */
		public function get_meta( string $key ) {
			return $this->meta[ $key ] ?? '';
		}

		/**
		 * Write one meta value.
		 *
		 * @param string $key   Meta key.
		 * @param mixed  $value Meta value.
		 * @return void
		 */
		public function update_meta_data( string $key, $value ): void {
			$this->meta[ $key ] = $value;
		}

		/**
		 * Line items.
		 *
		 * @return array<int,WC_Mock_Order_Item>
		 */
		public function get_items(): array {
			return $this->items;
		}

		/**
		 * Billing email.
		 *
		 * @return string
		 */
		public function get_billing_email(): string {
			return $this->email;
		}

		/**
		 * Billing first name.
		 *
		 * @return string
		 */
		public function get_billing_first_name(): string {
			return 'Ana';
		}

		/**
		 * Persist. Counted so a test can prove the sent marker was written.
		 *
		 * @return void
		 */
		public function save(): void {
			++$this->saves;
		}
	}
}

if ( ! class_exists( 'WC_Mock_Mailer' ) ) {
	/**
	 * Spy for WC_Emails: keeps every message instead of sending it.
	 */
	class WC_Mock_Mailer {

		/**
		 * Sent messages, each { to, subject, body }.
		 *
		 * @var array<int,array<string,string>>
		 */
		public array $sent = array();

		/**
		 * WooCommerce's branded email shell. The stub keeps the body only.
		 *
		 * @param string $heading Email heading.
		 * @param string $message Email body.
		 * @return string
		 */
		public function wrap_message( string $heading, string $message ): string {
			return '<h1>' . $heading . '</h1>' . $message;
		}

		/**
		 * Record a message. The last two arguments exist because WC_Emails::send
		 * takes them; the theme passes both and PHP would fatal on the extras.
		 *
		 * @param string        $to          Recipient.
		 * @param string        $subject     Subject.
		 * @param string        $body        Wrapped body.
		 * @param string        $headers     Extra headers.
		 * @param array<int,mixed> $attachments Attachments.
		 * @return void
		 */
		public function send( string $to, string $subject, string $body = '', string $headers = '', array $attachments = array() ): void {
			$this->sent[] = array(
				'to'      => $to,
				'subject' => $subject,
				'body'    => $body,
			);
		}
	}
}
