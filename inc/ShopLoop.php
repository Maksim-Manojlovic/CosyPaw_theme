<?php
/**
 * ShopLoop — the shop page and the product cards WooCommerce prints in a loop.
 *
 * WooCommerce's own loop listed every colour of a design as a product of its
 * own: four flower pillows in a row, five round ones after them, each card
 * the same photograph in another shade. Here a design is one card:
 *
 *  - Collapse. On a product archive (the shop, a category, a tag; never a
 *    search, where a shopper may be after one colour by name) the main query
 *    leaves out every colour of a design but one — the first that can still be
 *    bought — so the count, the pages and the sorting all agree with what is
 *    printed. The designs are the ProductLine groups the landing pages already
 *    fold into swatch cards.
 *  - Swatches. That one card carries a dot per colour. Each dot is a link to
 *    its colour's page, so without script it still leads somewhere; with
 *    script (assets/js/components/LoopSwatches.js) it swaps the photograph,
 *    the links and the add-to-cart button over to that colour instead.
 *  - Title. The card names the design ("Cuddle Puff jastuk Cvetić", not
 *    "…, roze"), under a small line naming its range ("Cuddle Puff jastuci"),
 *    and drops the part of the name that line already says.
 *  - Photograph. The second picture of the gallery fades in over the first on
 *    hover, on a device that has one.
 *
 * Above the loop, on the shop page, a lead and a row of links to the ranges
 * (CategoryHubs::HUBS, the same landing pages the breadcrumbs lead to); while
 * Crni petak runs, a strip that opens its gift picker, since the picker no
 * longer opens on its own over the shop (BlackFriday::popup()).
 *
 * The default order is the best-selling first, unless the shop has chosen an
 * order of its own in WooCommerce's settings.
 *
 * @package CosyPaw
 */

declare(strict_types=1);

namespace Theme;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ShopLoop.
 */
final class ShopLoop {

	/**
	 * Product lines whose items are colours of a design (ProductLine::groups()).
	 * A line without groups simply contributes none.
	 *
	 * @var array<int,class-string<ProductLine>>
	 */
	private const LINES = array( Pillows::class, LongTowels::class );

	/**
	 * Name prefixes the range line above the title already says. Matched at
	 * the start of the name, case-sensitive, longest first.
	 *
	 * @var array<int,string>
	 */
	private const PREFIXES = array( 'Poklon paket ', 'Cuddle Puff ', 'Magična krpa ' );

	/**
	 * Groups on sale, built once per request.
	 *
	 * @var array<int,array{key:string,variants:array<int,array<string,mixed>>}>|null
	 */
	private ?array $groups = null;

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'pre_get_posts', array( $this, 'collapse_query' ) );

		add_filter( 'woocommerce_default_catalog_orderby', array( self::class, 'default_orderby' ) );

		// The photograph in a box of its own, so the badge and the second
		// picture are laid over the photograph and not the whole card. Stock's
		// "Rasprodato" (9) and WooCommerce's thumbnail (10) land inside.
		add_action( 'woocommerce_before_shop_loop_item_title', array( $this, 'open_media' ), 8 );
		add_action( 'woocommerce_before_shop_loop_item_title', array( $this, 'close_media' ), 12 );

		remove_action( 'woocommerce_shop_loop_item_title', 'woocommerce_template_loop_product_title', 10 );
		add_action( 'woocommerce_shop_loop_item_title', array( $this, 'title' ), 10 );

		// After the card's link closes (5), before the button (10): the dots
		// are links of their own and cannot sit inside another.
		add_action( 'woocommerce_after_shop_loop_item', array( $this, 'swatches' ), 7 );

		add_action( 'woocommerce_archive_description', array( $this, 'intro' ), 20 );
	}

	/* ---------------------------------------------------------------------
	 * Query
	 * ------------------------------------------------------------------ */

	/**
	 * Leave every colour of a design but one out of a product archive.
	 *
	 * @param \WP_Query $query Query.
	 * @return void
	 */
	public function collapse_query( $query ): void {
		if ( is_admin() || ! $query instanceof \WP_Query || ! $query->is_main_query() || $query->is_search() ) {
			return;
		}

		$taxonomies = function_exists( 'get_object_taxonomies' ) ? get_object_taxonomies( 'product' ) : array( 'product_cat', 'product_tag' );
		if ( ! $query->is_post_type_archive( 'product' ) && ! $query->is_tax( $taxonomies ) ) {
			return;
		}

		$hidden = self::collapse( $this->groups() )['hidden'];
		if ( ! $hidden ) {
			return;
		}

		$query->set( 'post__not_in', array_values( array_unique( array_merge( array_map( 'intval', (array) $query->get( 'post__not_in' ) ), $hidden ) ) ) );
	}

	/**
	 * Which product shows for each design, and which colours are left out.
	 *
	 * The card is the first colour that can be bought; when every colour is
	 * sold out, the first. A design with one colour on sale has nothing to
	 * fold and is left alone.
	 *
	 * @param array<int,array{key:string,variants:array<int,array<string,mixed>>}> $groups ProductLine::groups() output.
	 * @return array{shown:array<int,array<int,array<string,mixed>>>,hidden:array<int,int>} `shown`: product id on show => the design's variants; `hidden`: product ids left out.
	 */
	public static function collapse( array $groups ): array {
		$shown  = array();
		$hidden = array();

		foreach ( $groups as $group ) {
			$variants = array_values( (array) ( $group['variants'] ?? array() ) );
			if ( count( $variants ) < 2 ) {
				continue;
			}

			$pick = (int) $variants[0]['id'];
			foreach ( $variants as $variant ) {
				if ( empty( $variant['sold_out'] ) ) {
					$pick = (int) $variant['id'];
					break;
				}
			}

			$shown[ $pick ] = $variants;
			foreach ( $variants as $variant ) {
				if ( (int) $variant['id'] !== $pick ) {
					$hidden[] = (int) $variant['id'];
				}
			}
		}

		return array(
			'shown'  => $shown,
			'hidden' => $hidden,
		);
	}

	/**
	 * Default sorting: best-selling first, unless the shop chose otherwise.
	 *
	 * WooCommerce's own default ("menu_order") falls back to the title when no
	 * product has an order set — which put the shop in alphabetical order.
	 * Any other value in its settings was a choice and is kept.
	 *
	 * @param mixed $orderby Configured default.
	 * @return mixed
	 */
	public static function default_orderby( $orderby ) {
		return 'menu_order' === $orderby || '' === $orderby || null === $orderby ? 'popularity' : $orderby;
	}

	/* ---------------------------------------------------------------------
	 * Card
	 * ------------------------------------------------------------------ */

	/**
	 * Open the photograph's box.
	 *
	 * @return void
	 */
	public function open_media(): void {
		echo '<span class="loop-media">';
	}

	/**
	 * The second photograph, and close the box.
	 *
	 * @return void
	 */
	public function close_media(): void {
		global $product;

		$gallery = is_object( $product ) && is_callable( array( $product, 'get_gallery_image_ids' ) ) ? array_map( 'intval', (array) $product->get_gallery_image_ids() ) : array();
		$second  = (int) ( $gallery[0] ?? 0 );

		if ( $second > 0 ) {
			// Decorative: the first photograph already carries the alt text.
			echo wp_get_attachment_image(
				$second,
				'woocommerce_thumbnail',
				false,
				array(
					'class'       => 'loop-media__alt',
					'alt'         => '',
					'loading'     => 'lazy',
					'decoding'    => 'async',
					'aria-hidden' => 'true',
				)
			);
		}

		echo '</span>';
	}

	/**
	 * Range line and title.
	 *
	 * @return void
	 */
	public function title(): void {
		global $product;

		if ( ! is_object( $product ) || ! is_callable( array( $product, 'get_name' ) ) ) {
			return;
		}

		$id      = (int) $product->get_id();
		$name    = (string) $product->get_name();
		$grouped = isset( $this->shown()[ $id ] );
		$range   = $this->range_label( $id );

		echo self::title_html( $name, $range, $grouped ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- title_html() escapes.
	}

	/**
	 * The title markup: a range line, when there is one, and the name.
	 *
	 * @param string $name    Product name, as WooCommerce returns it (translated).
	 * @param string $range   Translated range label, or ''.
	 * @param bool   $grouped Whether the card stands for every colour of a design.
	 * @return string
	 */
	public static function title_html( string $name, string $range, bool $grouped ): string {
		$title = $grouped ? self::design_name( $name ) : $name;
		$title = '' !== $range ? self::short_title( $title ) : $title;

		return sprintf(
			'%1$s<h2 class="woocommerce-loop-product__title">%2$s</h2>',
			'' !== $range ? '<span class="loop-range">' . esc_html( $range ) . '</span>' : '',
			esc_html( $title )
		);
	}

	/**
	 * A name without the prefix the range line says already.
	 *
	 * "Poklon paket Za vrtić" → "Za vrtić", "Cuddle Puff jastuk Cvetić" →
	 * "Jastuk Cvetić". A name that is nothing but the prefix is left whole.
	 *
	 * @param string $name Name.
	 * @return string
	 */
	public static function short_title( string $name ): string {
		foreach ( self::PREFIXES as $prefix ) {
			if ( 0 === strpos( $name, $prefix ) && strlen( $name ) > strlen( $prefix ) ) {
				$rest = substr( $name, strlen( $prefix ) );

				return mb_strtoupper( mb_substr( $rest, 0, 1 ) ) . mb_substr( $rest, 1 );
			}
		}

		return $name;
	}

	/**
	 * A colour's name without its colour: "Peškir Meda, bež" → "Peškir Meda".
	 *
	 * @param string $name Name.
	 * @return string
	 */
	public static function design_name( string $name ): string {
		$cut = strrpos( $name, ',' );

		return false === $cut || 0 === $cut ? $name : rtrim( substr( $name, 0, $cut ) );
	}

	/**
	 * The dots under a design's card.
	 *
	 * @return void
	 */
	public function swatches(): void {
		global $product;

		$id       = is_object( $product ) && is_callable( array( $product, 'get_id' ) ) ? (int) $product->get_id() : 0;
		$variants = $this->shown()[ $id ] ?? array();

		if ( ! $variants ) {
			return;
		}

		$dots = array();
		foreach ( $variants as $variant ) {
			$image  = (int) ( $variant['image_id'] ?? 0 );
			$src    = $image > 0 ? wp_get_attachment_image_src( $image, 'woocommerce_thumbnail' ) : false;
			$dots[] = array(
				'id'       => (int) $variant['id'],
				'color'    => (string) ( $variant['color'] ?? '' ),
				'swatch'   => (string) ( $variant['swatch'] ?? '' ),
				'head'     => (string) ( $variant['head'] ?? '' ),
				'name'     => (string) ( $variant['name'] ?? '' ),
				'url'      => (string) ( $variant['permalink'] ?? '' ),
				'cart'     => (string) ( $variant['add_to_cart_url'] ?? '' ),
				'image'    => is_array( $src ) ? (string) $src[0] : '',
				'srcset'   => $image > 0 ? (string) wp_get_attachment_image_srcset( $image, 'woocommerce_thumbnail' ) : '',
				'alt'      => $image > 0 ? (string) get_post_meta( $image, '_wp_attachment_image_alt', true ) : '',
				'sold_out' => ! empty( $variant['sold_out'] ),
			);
		}

		echo self::swatches_html( $dots, $id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- swatches_html() escapes.
	}

	/**
	 * The dots: a link per colour, carrying what the card needs to switch to it.
	 *
	 * @param array<int,array<string,mixed>> $dots    Per colour: id, color, swatch, head, name, url, cart, image, srcset, alt, sold_out.
	 * @param int                            $current Product id the card opens on.
	 * @return string HTML, '' for fewer than two colours.
	 */
	public static function swatches_html( array $dots, int $current ): string {
		if ( count( $dots ) < 2 ) {
			return '';
		}

		$items = '';
		foreach ( $dots as $dot ) {
			$is_current = (int) $dot['id'] === $current;
			$head       = (string) ( $dot['head'] ?? '' );
			$face       = '' !== $head
				? sprintf( '<img class="loop-swatch__dot loop-swatch__dot--head" src="%s" alt="" width="28" height="28" loading="lazy" decoding="async">', esc_url( $head ) )
				: sprintf( '<span class="loop-swatch__dot" style="--swatch: %s" aria-hidden="true"></span>', esc_attr( (string) $dot['swatch'] ) );

			$items .= sprintf(
				'<a class="loop-swatch%1$s" href="%2$s" title="%3$s" aria-label="%3$s"%4$s data-id="%5$d" data-name="%6$s" data-cart="%7$s" data-image="%8$s" data-srcset="%9$s" data-alt="%10$s" data-sold-out="%11$s">%12$s</a>',
				! empty( $dot['sold_out'] ) ? ' is-sold-out' : '',
				esc_url( (string) $dot['url'] ),
				esc_attr( (string) $dot['color'] ),
				$is_current ? ' aria-current="true"' : '',
				(int) $dot['id'],
				esc_attr( (string) $dot['name'] ),
				esc_url( (string) $dot['cart'] ),
				esc_url( (string) $dot['image'] ),
				esc_attr( (string) $dot['srcset'] ),
				esc_attr( (string) $dot['alt'] ),
				! empty( $dot['sold_out'] ) ? '1' : '0',
				$face
			);
		}

		return sprintf(
			'<div class="loop-swatches" data-loop-swatches data-sold-out-label="%1$s" data-add-label="%2$s"><span class="screen-reader-text">%3$s</span>%4$s</div>',
			esc_attr__( 'Rasprodato', 'cosypaw' ),
			/* translators: %s: product name. */
			esc_attr__( 'Dodaj %s u korpu', 'cosypaw' ),
			esc_html__( 'Izaberi boju', 'cosypaw' ),
			$items
		);
	}

	/* ---------------------------------------------------------------------
	 * Above the loop
	 * ------------------------------------------------------------------ */

	/**
	 * Lead, range links and the Crni petak strip, on the shop page.
	 *
	 * @return void
	 */
	public function intro(): void {
		if ( ! function_exists( 'is_shop' ) || ! is_shop() || ( function_exists( 'is_search' ) && is_search() ) ) {
			return;
		}

		$links = array();
		foreach ( CategoryHubs::HUBS as $slug => $hub ) {
			$url = get_term_link( (string) $slug, 'product_cat' );
			if ( is_string( $url ) && '' !== $url ) {
				// phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText -- HUBS labels are msgids.
				$links[] = array( 'url' => $url, 'label' => __( (string) $hub[1], 'cosypaw' ) );
			}
		}

		$promo = '';
		if ( class_exists( BlackFriday::class ) && BlackFriday::active() ) {
			$promo = sprintf(
				/* translators: %s: formatted order value, e.g. "1.490 RSD". */
				__( 'Novogodišnji poklon uz svaku porudžbinu od %s', 'cosypaw' ),
				Catalog::format_price( BlackFriday::TIERS[1] )
			);
		}

		echo self::intro_html( $links, $promo ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- intro_html() escapes.
	}

	/**
	 * The intro markup.
	 *
	 * @param array<int,array{url:string,label:string}> $links Range links, in order.
	 * @param string                                    $promo Translated Crni petak line, or '' while it does not run.
	 * @return string
	 */
	public static function intro_html( array $links, string $promo ): string {
		$chips = '';
		foreach ( $links as $link ) {
			$chips .= sprintf(
				'<li><a class="shop-ranges__link" href="%1$s">%2$s</a></li>',
				esc_url( $link['url'] ),
				esc_html( $link['label'] )
			);
		}

		$html = sprintf(
			'<p class="shop-intro__lead">%s</p>',
			esc_html__( 'Ručno šiveni peškiri, Cuddle Puff jastuci i pokloni koji greju. Izaberite kolekciju ili pogledajte sve.', 'cosypaw' )
		);

		if ( '' !== $chips ) {
			$html .= sprintf(
				'<nav class="shop-ranges" aria-label="%1$s"><ul class="shop-ranges__list">%2$s</ul></nav>',
				esc_attr__( 'Kolekcije', 'cosypaw' ),
				$chips
			);
		}

		if ( '' !== $promo ) {
			$html .= sprintf(
				'<button type="button" class="shop-promo" data-gift-open><span class="shop-promo__text">%1$s</span><span class="shop-promo__cta">%2$s</span></button>',
				esc_html( $promo ),
				esc_html__( 'Izaberite poklon', 'cosypaw' )
			);
		}

		return '<div class="shop-intro">' . $html . '</div>';
	}

	/* ---------------------------------------------------------------------
	 * Internals
	 * ------------------------------------------------------------------ */

	/**
	 * Product id on show => its design's variants.
	 *
	 * @return array<int,array<int,array<string,mixed>>>
	 */
	private function shown(): array {
		return self::collapse( $this->groups() )['shown'];
	}

	/**
	 * Every line's groups on sale.
	 *
	 * @return array<int,array{key:string,variants:array<int,array<string,mixed>>}>
	 */
	private function groups(): array {
		if ( null === $this->groups ) {
			$this->groups = array();
			foreach ( self::LINES as $line ) {
				if ( class_exists( $line ) ) {
					$this->groups = array_merge( $this->groups, $line::groups( $line::products() ) );
				}
			}
		}

		return $this->groups;
	}

	/**
	 * The range a product belongs to (its top-level category's hub label), or
	 * '' when it has none, or when that range's own page is the one on show.
	 *
	 * @param int $product_id Product id.
	 * @return string
	 */
	private function range_label( int $product_id ): string {
		$terms = get_the_terms( $product_id, 'product_cat' );
		if ( ! is_array( $terms ) ) {
			return '';
		}

		foreach ( $terms as $term ) {
			$top = $term;
			while ( $top instanceof \WP_Term && $top->parent > 0 ) {
				$parent = get_term( (int) $top->parent, 'product_cat' );
				if ( ! $parent instanceof \WP_Term ) {
					break;
				}
				$top = $parent;
			}

			$slug = $top instanceof \WP_Term ? (string) $top->slug : '';
			if ( isset( CategoryHubs::HUBS[ $slug ] ) ) {
				if ( function_exists( 'is_product_category' ) && is_product_category( $slug ) ) {
					return '';
				}

				// phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText -- HUBS labels are msgids.
				return __( CategoryHubs::HUBS[ $slug ][1], 'cosypaw' );
			}
		}

		return '';
	}
}
