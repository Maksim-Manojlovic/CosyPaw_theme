<?php
/**
 * CategoryHubs — one hub per product line: the landing page, not the category.
 *
 * Every line had two indexable pages with near-identical titles: the landing
 * page (\Theme\Pages) and the WooCommerce category of the same name. The
 * landing pages are the better page — copy, swatch cards, every product — but
 * every product page linked the category (breadcrumb, "Kategorije:"), so the
 * category got the links and the landing page only the nav's.
 *
 * Here the landing page becomes the hub:
 *
 *  - Breadcrumbs (WooCommerce's trail and Yoast's, which feeds the
 *    BreadcrumbList schema) point a line's crumb at its landing page, under
 *    the name the footer uses ("Dečiji peškiri", not the category's "Peškiri",
 *    which the nav uses for the teddy towels).
 *  - The product page's "Kategorije:" line names a redirected category as
 *    its crumb does.
 *  - REDIRECTED categories link straight to their landing page wherever
 *    WordPress builds the term's URL, and the category page itself answers
 *    with a 301 to it. Their landing pages list every product the category
 *    did. Subcategories (Životinjice, Zalogajčići…) are untouched.
 *  - The gift bundles' category is not redirected: its landing page lists
 *    only the bundles that are a deal today, so the category is the one path
 *    to the others. It stays reachable through the product pages'
 *    "Kategorije:" link, noindexed and out of the sitemap.
 *
 * Nothing is written to the database; a landing page that does not exist
 * leaves its category exactly as it was.
 *
 * @package CosyPaw
 */

declare(strict_types=1);

namespace Theme;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * CategoryHubs.
 */
final class CategoryHubs {

	/**
	 * Taxonomy.
	 */
	private const TAXONOMY = 'product_cat';

	/**
	 * Top-level category slug => [ Pages::REGISTRY key, crumb label msgid ].
	 *
	 * @var array<string,array{0:string,1:string}>
	 */
	public const HUBS = array(
		'peskiri'             => array( 'motivi', 'Dečiji peškiri' ),
		'dugi-peskiri'        => array( 'dugi', 'Peškiri sa medom' ),
		'cuddle-puff-jastuci' => array( 'jastuci', 'Cuddle Puff jastuci' ),
		'magicne-krpe'        => array( 'krpe', 'Magične krpe' ),
		'poklon-paketi'       => array( 'paketi', 'Poklon paketi' ),
	);

	/**
	 * Categories whose landing page lists everything they do: linked as, and
	 * redirected to, the landing page.
	 *
	 * @var string[]
	 */
	public const REDIRECTED = array( 'peskiri', 'dugi-peskiri', 'cuddle-puff-jastuci', 'magicne-krpe' );

	/**
	 * Landing page URL per category slug, this request.
	 *
	 * @var array<string,string>
	 */
	private array $urls = array();

	/**
	 * Resolves a Pages::REGISTRY key to its URL ('' while the page is missing).
	 *
	 * @var callable(string):string
	 */
	private $page_url;

	/**
	 * Constructor.
	 *
	 * @param callable(string):string|null $page_url Landing page URL by REGISTRY key; Pages::url() by default.
	 */
	public function __construct( ?callable $page_url = null ) {
		$this->page_url = $page_url ?? array( Pages::class, 'url' );

		add_filter( 'term_link', array( $this, 'term_link' ), 10, 3 );
		add_action( 'template_redirect', array( $this, 'redirect' ), 1 );
		add_filter( 'woocommerce_get_breadcrumb', array( $this, 'woocommerce_crumbs' ), 20 );
		add_filter( 'wpseo_breadcrumb_links', array( $this, 'yoast_crumbs' ), 20 );
		add_filter( 'term_links-product_cat', array( $this, 'term_links' ), 20 );
		add_filter( 'wpseo_robots', array( $this, 'robots' ), 25 );
		add_filter( 'wpseo_exclude_from_sitemap_by_term_ids', array( $this, 'exclude_from_sitemap' ), 25 );
	}

	/**
	 * The landing page of a hub category, or ''.
	 *
	 * @param string $slug Category slug.
	 * @return string
	 */
	public function landing( string $slug ): string {
		if ( ! isset( self::HUBS[ $slug ] ) ) {
			return '';
		}

		if ( ! isset( $this->urls[ $slug ] ) ) {
			$this->urls[ $slug ] = (string) ( $this->page_url )( self::HUBS[ $slug ][0] );
		}

		return $this->urls[ $slug ];
	}

	/**
	 * A redirected category's URL is its landing page.
	 *
	 * @param mixed $url      Term URL.
	 * @param mixed $term     Term.
	 * @param mixed $taxonomy Taxonomy.
	 * @return mixed
	 */
	public function term_link( $url, $term, $taxonomy ) {
		if ( self::TAXONOMY !== $taxonomy || ! $term instanceof \WP_Term || ! in_array( $term->slug, self::REDIRECTED, true ) ) {
			return $url;
		}

		$landing = $this->landing( $term->slug );

		return '' !== $landing ? $landing : $url;
	}

	/**
	 * 301 from a redirected category (any page of it) to its landing page.
	 *
	 * @return void
	 */
	public function redirect(): void {
		$slug = $this->current_category();
		if ( '' === $slug || ! in_array( $slug, self::REDIRECTED, true ) ) {
			return;
		}

		$landing = $this->landing( $slug );
		if ( '' !== $landing && wp_safe_redirect( $landing, 301, 'CosyPaw' ) ) {
			exit;
		}
	}

	/**
	 * WooCommerce's trail: a hub category's crumb becomes its landing page.
	 *
	 * @param mixed $crumbs Array of [ label, url ].
	 * @return mixed
	 */
	public function woocommerce_crumbs( $crumbs ) {
		if ( ! is_array( $crumbs ) ) {
			return $crumbs;
		}

		foreach ( $crumbs as $i => $crumb ) {
			$hub = $this->hub_for_url( (string) ( $crumb[1] ?? '' ) );
			if ( null !== $hub ) {
				$crumbs[ $i ] = array( $hub['label'], $hub['url'] );
			}
		}

		return $crumbs;
	}

	/**
	 * Yoast's trail (and with it the BreadcrumbList schema): same.
	 *
	 * @param mixed $links Array of [ url, text, term_id? … ].
	 * @return mixed
	 */
	public function yoast_crumbs( $links ) {
		if ( ! is_array( $links ) ) {
			return $links;
		}

		foreach ( $links as $i => $link ) {
			if ( ! is_array( $link ) ) {
				continue;
			}

			$hub = null;
			if ( ! empty( $link['term_id'] ) ) {
				$term = get_term( (int) $link['term_id'], self::TAXONOMY );
				$hub  = $term instanceof \WP_Term ? $this->hub( $term->slug ) : null;
			}
			$hub = $hub ?? $this->hub_for_url( (string) ( $link['url'] ?? '' ) );

			if ( null !== $hub ) {
				$links[ $i ]['url']  = $hub['url'];
				$links[ $i ]['text'] = $hub['label'];
				unset( $links[ $i ]['term_id'], $links[ $i ]['term'] );
			}
		}

		return $this->product_trail( $links );
	}

	/**
	 * On a product page Yoast's trail ran Home › Prodavnica (/shop/, now
	 * noindexed) › the product, under the name its index stored — which can be
	 * another language's, if an English admin session built it. The shop
	 * crumb becomes the product's hub (or goes, without one), and the last
	 * crumb carries the product's name as this page prints it.
	 *
	 * @param array<int,mixed> $links Yoast's trail.
	 * @return array<int,mixed>
	 */
	private function product_trail( array $links ): array {
		if ( ! function_exists( 'is_singular' ) || ! is_singular( 'product' ) ) {
			return $links;
		}

		$product_id = (int) get_queried_object_id();
		$shop       = function_exists( 'wc_get_page_permalink' ) ? (string) wc_get_page_permalink( 'shop' ) : '';
		$hub        = $this->product_hub( $product_id );

		foreach ( $links as $i => $link ) {
			if ( ! is_array( $link ) || '' === $shop || untrailingslashit( (string) ( $link['url'] ?? '' ) ) !== untrailingslashit( $shop ) ) {
				continue;
			}

			if ( null === $hub ) {
				unset( $links[ $i ] );
			} else {
				$links[ $i ] = array(
					'url'  => $hub['url'],
					'text' => $hub['label'],
				);
			}
		}

		$links = array_values( $links );
		$last  = count( $links ) - 1;
		if ( $last > 0 && is_array( $links[ $last ] ) && $product_id > 0 ) {
			$links[ $last ]['text'] = (string) get_the_title( $product_id );
		}

		return $links;
	}

	/**
	 * The hub a product's categories belong to, or null.
	 *
	 * @param int $product_id Product id.
	 * @return array{url:string,label:string}|null
	 */
	private function product_hub( int $product_id ): ?array {
		$terms = $product_id > 0 ? get_the_terms( $product_id, self::TAXONOMY ) : false;

		foreach ( is_array( $terms ) ? $terms : array() as $term ) {
			if ( ! $term instanceof \WP_Term ) {
				continue;
			}

			$slug = (string) $term->slug;
			if ( ! isset( self::HUBS[ $slug ] ) && ! empty( $term->parent ) ) {
				$parent = get_term( (int) $term->parent, self::TAXONOMY );
				$slug   = $parent instanceof \WP_Term ? (string) $parent->slug : $slug;
			}

			$hub = $this->hub( $slug );
			if ( null !== $hub ) {
				return $hub;
			}
		}

		return null;
	}

	/**
	 * "Kategorije: Dečiji peškiri" on the product page: a link that leads to
	 * a landing page (term_link() above) carries that hub's name.
	 *
	 * @param mixed $links Category links, HTML.
	 * @return mixed
	 */
	public function term_links( $links ) {
		if ( ! is_array( $links ) ) {
			return $links;
		}

		foreach ( $links as $i => $link ) {
			if ( ! is_string( $link ) || ! preg_match( '/href="([^"]+)"/', $link, $m ) ) {
				continue;
			}

			foreach ( self::REDIRECTED as $slug ) {
				$hub = $this->hub( $slug );
				if ( null !== $hub && untrailingslashit( html_entity_decode( $m[1] ) ) === untrailingslashit( $hub['url'] ) ) {
					$links[ $i ] = (string) preg_replace( '/>[^<]*<\/a>$/', '>' . esc_html( $hub['label'] ) . '</a>', $link );
					break;
				}
			}
		}

		return $links;
	}

	/**
	 * The gift bundles' category: reachable, not indexed.
	 *
	 * @param mixed $robots Robots directive.
	 * @return mixed
	 */
	public function robots( $robots ) {
		return 'poklon-paketi' === $this->current_category() && '' !== $this->landing( 'poklon-paketi' ) ? 'noindex, follow' : $robots;
	}

	/**
	 * Every hub category whose landing page exists leaves the sitemap: the
	 * landing page is the one to list.
	 *
	 * @param mixed $ids Term ids already excluded.
	 * @return int[]
	 */
	public function exclude_from_sitemap( $ids ): array {
		$ids = array_map( 'intval', (array) $ids );

		foreach ( array_keys( self::HUBS ) as $slug ) {
			$term = '' !== $this->landing( $slug ) ? get_term_by( 'slug', $slug, self::TAXONOMY ) : false;
			if ( is_object( $term ) && ! empty( $term->term_id ) ) {
				$ids[] = (int) $term->term_id;
			}
		}

		return array_values( array_unique( $ids ) );
	}

	/* ---------------------------------------------------------------------
	 * Internals
	 * ------------------------------------------------------------------ */

	/**
	 * Slug of the product category on show (the term itself, not a child), or ''.
	 *
	 * @return string
	 */
	private function current_category(): string {
		if ( ! function_exists( 'is_tax' ) || ! is_tax( self::TAXONOMY ) ) {
			return '';
		}

		$term = get_queried_object();

		return $term instanceof \WP_Term ? (string) $term->slug : '';
	}

	/**
	 * Hub of a category slug: its landing URL and translated crumb label.
	 *
	 * @param string $slug Category slug.
	 * @return array{url:string,label:string}|null
	 */
	private function hub( string $slug ): ?array {
		$url = $this->landing( $slug );
		if ( '' === $url ) {
			return null;
		}

		// phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText -- HUBS labels are msgids.
		return array( 'url' => $url, 'label' => __( self::HUBS[ $slug ][1], 'cosypaw' ) );
	}

	/**
	 * Hub whose category or landing URL a crumb points at, or null.
	 *
	 * @param string $url Crumb URL.
	 * @return array{url:string,label:string}|null
	 */
	private function hub_for_url( string $url ): ?array {
		if ( '' === $url ) {
			return null;
		}

		foreach ( array_keys( self::HUBS ) as $slug ) {
			$hub = $this->hub( $slug );
			if ( null === $hub ) {
				continue;
			}

			if ( untrailingslashit( $url ) === untrailingslashit( $hub['url'] ) ) {
				return $hub;
			}

			$term = get_term_by( 'slug', $slug, self::TAXONOMY );
			if ( $term instanceof \WP_Term ) {
				// The category's own URL, without the term_link filter above.
				remove_filter( 'term_link', array( $this, 'term_link' ), 10 );
				$own = get_term_link( $term );
				add_filter( 'term_link', array( $this, 'term_link' ), 10, 3 );

				if ( is_string( $own ) && untrailingslashit( $url ) === untrailingslashit( $own ) ) {
					return $hub;
				}
			}
		}

		return null;
	}
}
