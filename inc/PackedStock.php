<?php
/**
 * PackedStock — stock for what rides inside a package.
 *
 * A towel picked in the builder never becomes an order line of its own: the
 * line is the package product ("Single", "2+1 paket"), and the towels go
 * along as `cosypaw_motifs`. A gift bundle is the same, its parts riding as
 * `cosypaw_bundle`. WooCommerce reduces stock for the product on the line
 * and nothing else, so an order for a 2+1 package left all three towels on
 * the shelf: the shop sold the last Sunđer Bob and wp-admin still had one.
 *
 * This class does the rest of WooCommerce's job, on WooCommerce's own
 * moments. When an order's stock is reduced, every packed product that
 * counts stock goes down by what the line holds, and the order says so in
 * WooCommerce's own "Stock levels reduced" note; when the order is cancelled and its stock restored, what was taken
 * goes back. What was taken is written on the line itself, so a second
 * reduce takes nothing twice and a restore gives back exactly that, even
 * after the product map has changed.
 *
 * The cart is held to the same count. Stock only stops a sold-out towel;
 * three of the last one in a package, or one packed and one bought on its
 * own, would otherwise reach the order.
 *
 * @package CosyPaw
 */

declare(strict_types=1);

namespace Theme;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * PackedStock.
 */
final class PackedStock {

	/**
	 * Builder towels on a cart item and an order line: comma-separated motif ids.
	 */
	public const MOTIFS_KEY = 'cosypaw_motifs';

	/**
	 * Order line meta: what this class took from stock, product id => quantity.
	 */
	public const REDUCED_META = '_cosypaw_packed_stock_reduced';

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'woocommerce_reduce_order_stock', array( $this, 'reduce' ) );
		add_action( 'woocommerce_restore_order_stock', array( $this, 'restore' ) );
		add_action( 'woocommerce_check_cart_items', array( $this, 'check_cart' ) );
	}

	/**
	 * What one line holds packed inside it: product id => quantity.
	 *
	 * @param string $motifs Builder motif ids, comma-separated.
	 * @param string $bundle Gift bundle packing list, as GiftBundles::encode() writes it.
	 * @param int    $qty    How many of the line.
	 * @return array<int,int>
	 */
	public static function packed( string $motifs, string $bundle, int $qty ): array {
		$qty = max( 1, $qty );
		$out = array();

		if ( '' !== trim( $motifs ) ) {
			$map = (array) get_option( WooCommerce::PRODUCT_MAP_OPTION, array() );

			foreach ( explode( ',', $motifs ) as $id ) {
				$product_id = (int) ( $map[ trim( $id ) ] ?? 0 );
				if ( $product_id > 0 ) {
					$out[ $product_id ] = ( $out[ $product_id ] ?? 0 ) + $qty;
				}
			}
		}

		if ( '' !== trim( $bundle ) ) {
			foreach ( GiftBundles::decode( $bundle ) as $part ) {
				$product = GiftBundles::part_product( $part[0], $part[1] );
				if ( null !== $product && $product->get_id() > 0 ) {
					$out[ $product->get_id() ] = ( $out[ $product->get_id() ] ?? 0 ) + $qty;
				}
			}
		}

		return $out;
	}

	/**
	 * Take the packed products of an order off the shelf.
	 *
	 * Runs on `woocommerce_reduce_order_stock`, right after WooCommerce has
	 * reduced the lines themselves.
	 *
	 * @param mixed $order The order (\WC_Order at runtime).
	 * @return void
	 */
	public function reduce( $order ): void {
		if ( ! is_object( $order ) || ! is_callable( array( $order, 'get_items' ) ) ) {
			return;
		}

		$changes = array();

		foreach ( $order->get_items() as $item ) {
			// A Black Friday gift is a product of its own, reduced by
			// WooCommerce; towels on it are a stray copy of the package's.
			if ( ! self::is_line( $item ) || $item->get_meta( self::REDUCED_META, true ) || $item->get_meta( BlackFriday::ORDER_META, true ) ) {
				continue;
			}

			$packed = self::packed(
				(string) $item->get_meta( self::MOTIFS_KEY, true ),
				(string) $item->get_meta( GiftBundlePicker::ITEM_KEY, true ),
				(int) $item->get_quantity()
			);

			$taken = array();

			foreach ( $packed as $product_id => $qty ) {
				$product = wc_get_product( $product_id );
				if ( ! self::counts_stock( $product ) ) {
					continue;
				}

				$new = wc_update_product_stock( $product, $qty, 'decrease' );
				if ( ! is_numeric( $new ) ) {
					continue;
				}

				$taken[ $product_id ] = $qty;
				$changes[]            = array(
					'product' => $product,
					'from'    => (int) $new + $qty,
					'to'      => (int) $new,
				);
			}

			if ( $taken ) {
				$item->update_meta_data( self::REDUCED_META, $taken );
				$item->save();
			}
		}

		if ( ! $changes ) {
			return;
		}

		// WooCommerce's own "Stock levels reduced" note and low/no-stock
		// emails, exactly as it writes them for the lines it reduced itself.
		if ( function_exists( 'wc_trigger_stock_change_notifications' ) ) {
			wc_trigger_stock_change_notifications( $order, $changes );
			return;
		}

		$order->add_order_note(
			sprintf(
				/* translators: %s: list of products with their stock change, e.g. "Sunđer Bob 1→0". */
				__( 'Zalihe smanjene za proizvode iz paketa: %s', 'cosypaw' ),
				self::describe( $changes )
			)
		);
	}

	/**
	 * Put back what reduce() took, when WooCommerce restores an order's stock.
	 *
	 * @param mixed $order The order (\WC_Order at runtime).
	 * @return void
	 */
	public function restore( $order ): void {
		if ( ! is_object( $order ) || ! is_callable( array( $order, 'get_items' ) ) ) {
			return;
		}

		$changes = array();

		foreach ( $order->get_items() as $item ) {
			if ( ! self::is_line( $item ) ) {
				continue;
			}

			$taken = $item->get_meta( self::REDUCED_META, true );
			if ( ! is_array( $taken ) || ! $taken ) {
				continue;
			}

			foreach ( $taken as $product_id => $qty ) {
				$product = wc_get_product( (int) $product_id );
				if ( ! self::counts_stock( $product ) ) {
					continue;
				}

				$new = wc_update_product_stock( $product, (int) $qty, 'increase' );
				if ( is_numeric( $new ) ) {
					$changes[] = array(
						'product' => $product,
						'from'    => (int) $new - (int) $qty,
						'to'      => (int) $new,
					);
				}
			}

			$item->delete_meta_data( self::REDUCED_META );
			$item->save();
		}

		if ( $changes ) {
			$order->add_order_note(
				sprintf(
					/* translators: %s: list of products with their stock change, e.g. "Sunđer Bob 0→1". */
					__( 'Zalihe vraćene za proizvode iz paketa: %s', 'cosypaw' ),
					self::describe( $changes )
				)
			);
		}
	}

	/**
	 * Stop a cart that wants more of a product than the shop has, counting
	 * what is packed in its packages together with what is bought on its own.
	 *
	 * A product that is sold out outright is Stock's to name; a cart holding
	 * none of it packed is WooCommerce's.
	 *
	 * @return void
	 */
	public function check_cart(): void {
		if ( ! function_exists( 'WC' ) || ! WC()->cart instanceof \WC_Cart ) {
			return;
		}

		$packed = array();
		$plain  = array();

		foreach ( WC()->cart->get_cart() as $item ) {
			$qty  = max( 1, (int) ( $item['quantity'] ?? 1 ) );
			$gift = ! empty( $item[ BlackFriday::ITEM_KEY ] );

			foreach ( $gift ? array() : self::packed( (string) ( $item[ self::MOTIFS_KEY ] ?? '' ), (string) ( $item[ GiftBundlePicker::ITEM_KEY ] ?? '' ), $qty ) as $product_id => $n ) {
				$packed[ $product_id ] = ( $packed[ $product_id ] ?? 0 ) + $n;
			}

			$own = (int) ( ! empty( $item['variation_id'] ) ? $item['variation_id'] : ( $item['product_id'] ?? 0 ) );
			if ( $own > 0 ) {
				$plain[ $own ] = ( $plain[ $own ] ?? 0 ) + $qty;
			}
		}

		foreach ( $packed as $product_id => $n ) {
			$product = wc_get_product( $product_id );
			if ( ! self::counts_stock( $product ) || Stock::sold_out( $product ) ) {
				continue;
			}

			if ( is_callable( array( $product, 'backorders_allowed' ) ) && $product->backorders_allowed() ) {
				continue;
			}

			$have = (int) $product->get_stock_quantity();
			$want = $n + ( $plain[ $product_id ] ?? 0 );

			if ( $want <= $have ) {
				continue;
			}

			wc_add_notice(
				sprintf(
					/* translators: 1: product name, 2: how many the shop has, 3: how many the cart holds. */
					__( 'Proizvoda „%1$s“ ima još %2$d kom., a u korpi ih je %3$d (zajedno sa onima u paketima). Smanji broj ili izaberi drugi.', 'cosypaw' ),
					(string) $product->get_name(),
					max( 0, $have ),
					$want
				),
				'error'
			);
		}
	}

	/**
	 * Whether an order item is a product line that can carry meta.
	 *
	 * @param mixed $item Order item.
	 * @return bool
	 */
	private static function is_line( $item ): bool {
		return is_object( $item )
			&& is_callable( array( $item, 'get_meta' ) )
			&& is_callable( array( $item, 'get_quantity' ) )
			&& is_callable( array( $item, 'update_meta_data' ) );
	}

	/**
	 * Whether a product keeps a stock count.
	 *
	 * @param mixed $product The product, or null.
	 * @return bool
	 */
	private static function counts_stock( $product ): bool {
		return is_object( $product )
			&& is_callable( array( $product, 'managing_stock' ) )
			&& $product->managing_stock();
	}

	/**
	 * "Sunđer Bob 1→0, Sova 4→3".
	 *
	 * @param array<int,array{product:object,from:int,to:int}> $changes Stock changes.
	 * @return string
	 */
	private static function describe( array $changes ): string {
		return implode(
			', ',
			array_map(
				static fn( array $change ): string => sprintf( '%s %d→%d', (string) $change['product']->get_name(), $change['from'], $change['to'] ),
				$changes
			)
		);
	}
}
