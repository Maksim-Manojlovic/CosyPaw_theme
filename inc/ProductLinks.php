<?php
/**
 * ProductLinks — what a product page links to below its summary.
 *
 * The audit of the live site found the product pages linking only their
 * category and three random "related" products:
 *
 *  - A gift bundle never linked the products it holds, so a shopper (or a
 *    crawler) could not get from "Kutak za dečiju sobu" to the pillow in it.
 *    Its page now lists them, each linked: "Šta je u paketu".
 *  - A towel, pillow, teddy towel or cloth never linked the bundles that hold
 *    it. Its page now lists those on offer: "Ima ga i u poklon paketu".
 *  - "Povezani proizvodi" were shuffled on every view, so one towel collected
 *    18 links by chance and others 4. They are now the products that follow
 *    this one in its own (deepest) category, round the ring — every product
 *    gets the same number of links from its neighbours, and the same page
 *    always links the same ones. Colours of the same pillow are skipped:
 *    the swatch row above already links them.
 *
 * @package CosyPaw
 */

declare(strict_types=1);

namespace Theme;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ProductLinks.
 */
final class ProductLinks {

	/**
	 * Most bundles listed under one product.
	 */
	private const MAX_BUNDLES = 3;

	/**
	 * Constructor.
	 */
	public function __construct() {
		// After the tabs (10) and the gift banner (12), before the related
		// products (20).
		add_action( 'woocommerce_after_single_product_summary', array( $this, 'render' ), 15 );

		add_filter( 'woocommerce_related_products', array( $this, 'related' ), 20, 2 );
		add_filter( 'woocommerce_product_related_posts_shuffle', '__return_false' );
		add_filter( 'woocommerce_output_related_products_args', array( $this, 'related_args' ), 20 );
	}

	/**
	 * The block under the summary, whichever applies.
	 *
	 * @return void
	 */
	public function render(): void {
		$product = function_exists( 'wc_get_product' ) ? wc_get_product() : null;
		if ( ! $product instanceof \WC_Product ) {
			return;
		}

		// Built from escaped parts below.
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo $this->html( (int) $product->get_id() );
	}

	/**
	 * The block for one product, or ''.
	 *
	 * @param int $product_id Product id.
	 * @return string
	 */
	public function html( int $product_id ): string {
		$bundle = GiftBundles::key_for( $product_id );
		if ( '' !== $bundle ) {
			return $this->contents( $bundle );
		}

		$part = GiftBundles::part_for_product( $product_id );

		return null !== $part ? $this->bundles( $part[0], $part[1] ) : '';
	}

	/**
	 * "Šta je u paketu": each part of a bundle's suggested packing list that
	 * is on sale, linked, once.
	 *
	 * @param string $bundle GiftBundles key.
	 * @return string
	 */
	private function contents( string $bundle ): string {
		$items = array();
		foreach ( GiftBundles::contents( $bundle ) as $part ) {
			$product = GiftBundles::part_product( (string) $part[0], (string) $part[1] );
			if ( null !== $product && ! isset( $items[ $product->get_id() ] ) ) {
				$items[ $product->get_id() ] = $this->item( $product, '' );
			}
		}

		return $this->section(
			__( 'Šta je u paketu', 'cosypaw' ),
			__( 'Svaki deo paketa možeš da pogledaš i kupiš i posebno.', 'cosypaw' ),
			$items
		);
	}

	/**
	 * "Ima ga i u poklon paketu": the bundles on offer that hold this part.
	 *
	 * @param string $line Component line.
	 * @param string $key  Part key.
	 * @return string
	 */
	private function bundles( string $line, string $key ): string {
		$items = array();
		foreach ( array_slice( GiftBundles::holding( $line, $key ), 0, self::MAX_BUNDLES ) as $row ) {
			$product = wc_get_product( (int) $row['id'] );
			if ( $product instanceof \WC_Product ) {
				$items[] = $this->item( $product, Catalog::format_price( (int) $row['price'] ) );
			}
		}

		return $this->section(
			__( 'Ima ga i u poklon paketu', 'cosypaw' ),
			__( 'Gotovi paketi u kojima je i ovaj proizvod — jeftinije nego kad ih kupuješ posebno.', 'cosypaw' ),
			$items
		);
	}

	/**
	 * One linked product: thumbnail, name and, optionally, a price.
	 *
	 * @param \WC_Product $product Product.
	 * @param string      $price   Formatted price, or ''.
	 * @return string
	 */
	private function item( \WC_Product $product, string $price ): string {
		$url = (string) get_permalink( $product->get_id() );

		return sprintf(
			'<li class="product-links__item"><a class="product-links__link" href="%1$s">%2$s<span class="product-links__text"><span class="product-links__name">%3$s</span>%4$s</span></a></li>',
			esc_url( $url ),
			$product->get_image_id() ? wp_get_attachment_image( (int) $product->get_image_id(), 'woocommerce_gallery_thumbnail', false, array( 'class' => 'product-links__img', 'loading' => 'lazy', 'alt' => '' ) ) : '',
			esc_html( $product->get_name() ),
			'' !== $price ? '<span class="product-links__price">' . esc_html( $price ) . '</span>' : ''
		);
	}

	/**
	 * The section around the items, or '' when there are none.
	 *
	 * @param string   $title Heading.
	 * @param string   $lead  One line under it.
	 * @param string[] $items Items.
	 * @return string
	 */
	private function section( string $title, string $lead, array $items ): string {
		if ( ! $items ) {
			return '';
		}

		return sprintf(
			'<section class="product-links"><h2 class="product-links__title">%1$s</h2><p class="product-links__lead">%2$s</p><ul class="product-links__list">%3$s</ul></section>',
			esc_html( $title ),
			esc_html( $lead ),
			implode( '', $items )
		);
	}

	/* ---------------------------------------------------------------------
	 * Related products
	 * ------------------------------------------------------------------ */

	/**
	 * The products after this one in its deepest category, round the ring.
	 * WooCommerce's own pick where there is no ring to walk.
	 *
	 * @param mixed $related    Product ids WooCommerce picked.
	 * @param mixed $product_id Product on screen.
	 * @return mixed
	 */
	public function related( $related, $product_id ) {
		$ring = $this->ring( (int) $product_id );

		return $ring ? $ring : $related;
	}

	/**
	 * Keep the ring's order: WooCommerce shuffles the related products again
	 * when it prints them unless told an order.
	 *
	 * @param mixed $args Related products args.
	 * @return mixed
	 */
	public function related_args( $args ) {
		if ( is_array( $args ) ) {
			$args['orderby'] = 'menu_order';
			$args['order']   = 'asc';
		}

		return $args;
	}

	/**
	 * The ring for one product: its siblings after it, then before it.
	 *
	 * @param int $product_id Product id.
	 * @return int[] Empty when it has no sibling to link.
	 */
	public function ring( int $product_id ): array {
		if ( $product_id < 1 ) {
			return array();
		}

		$siblings = $this->siblings( $product_id );
		$index    = array_search( $product_id, $siblings, true );
		$count    = count( $siblings );

		if ( false === $index || $count < 2 ) {
			return array();
		}

		$out = array();
		for ( $step = 1; $step < $count; $step++ ) {
			$out[] = $siblings[ ( $index + $step ) % $count ];
		}

		return $out;
	}

	/**
	 * Products in the same deepest category, in id order, the product itself
	 * included; other colours of the same pillow left out.
	 *
	 * @param int $product_id Product id.
	 * @return int[]
	 */
	private function siblings( int $product_id ): array {
		if ( ! function_exists( 'wc_get_products' ) ) {
			return array();
		}

		$slug = $this->deepest_category( $product_id );
		if ( '' === $slug ) {
			return array();
		}

		$ids = array_map(
			'intval',
			(array) wc_get_products(
				array(
					'status'       => 'publish',
					'limit'        => -1,
					'category'     => array( $slug ),
					'stock_status' => 'instock',
					'orderby'      => 'ID',
					'order'        => 'ASC',
					'return'       => 'ids',
				)
			)
		);

		if ( ! in_array( $product_id, $ids, true ) ) {
			$ids[] = $product_id;
			sort( $ids );
		}

		$group = Pillows::group_of( $product_id );
		if ( '' !== $group ) {
			$ids = array_values(
				array_filter( $ids, static fn( int $id ): bool => $id === $product_id || Pillows::group_of( $id ) !== $group )
			);
		}

		return $ids;
	}

	/**
	 * Slug of the product's deepest category ("zivotinjice" rather than
	 * "peskiri"), or ''.
	 *
	 * @param int $product_id Product id.
	 * @return string
	 */
	private function deepest_category( int $product_id ): string {
		$terms = get_the_terms( $product_id, 'product_cat' );
		if ( ! is_array( $terms ) || ! $terms ) {
			return '';
		}

		$best  = '';
		$depth = -1;
		foreach ( $terms as $term ) {
			if ( ! $term instanceof \WP_Term ) {
				continue;
			}
			$d = count( get_ancestors( (int) $term->term_id, 'product_cat', 'taxonomy' ) );
			if ( $d > $depth ) {
				$depth = $d;
				$best  = (string) $term->slug;
			}
		}

		return $best;
	}
}
