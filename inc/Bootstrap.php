<?php
/**
 * Core bootstrap class — wires the theme modules together via Dependency Injection.
 *
 * @package CosyPaw
 */

declare(strict_types=1);

namespace Theme;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Bootstrap.
 *
 * Instantiated exactly once from functions.php with a plain `new` call.
 * This class deliberately does NOT implement the Singleton pattern: no
 * private static $instance, no static factory, no getInstance(). All
 * sub-modules are created in the constructor and receive their dependencies
 * through constructor injection.
 */
final class Bootstrap {

	/**
	 * Theme text domain, injected from functions.php.
	 *
	 * @var string
	 */
	private string $text_domain;

	/**
	 * Theme setup module.
	 *
	 * @var Setup
	 */
	private Setup $setup;

	/**
	 * Asset (Vite) pipeline module.
	 *
	 * @var Assets
	 */
	private Assets $assets;

	/**
	 * WooCommerce integration module. Null when WooCommerce is inactive.
	 *
	 * @var WooCommerce|null
	 */
	private ?WooCommerce $woocommerce = null;

	/**
	 * Cart-level package pricing. Null when WooCommerce is inactive.
	 *
	 * @var BundlePricing|null
	 */
	private ?BundlePricing $bundle_pricing = null;

	/**
	 * Floating cart pill. Null when WooCommerce is inactive.
	 *
	 * @var FloatingCart|null
	 */
	private ?FloatingCart $floating_cart = null;

	/**
	 * Package offer on the cart, the checkout and the thank-you page. Null when
	 * WooCommerce is inactive.
	 *
	 * @var Upsell|null
	 */
	private ?Upsell $upsell = null;

	/**
	 * WooCommerce's Serbian, in Latin. Null when WooCommerce is inactive.
	 *
	 * @var ShopStrings|null
	 */
	private ?ShopStrings $shop_strings = null;

	/**
	 * Post-delivery review ask. Null when WooCommerce is inactive.
	 *
	 * @var ReviewRequest|null
	 */
	private ?ReviewRequest $review_request = null;

	/**
	 * Pooled review list for the landing page. Null when WooCommerce is
	 * inactive.
	 *
	 * @var Reviews|null
	 */
	private ?Reviews $reviews = null;

	/**
	 * Meta's automatic event setup switched off for the shop's pixel
	 * (WooCommerce only: the pixel is the Facebook for WooCommerce plugin's).
	 *
	 * @var MetaPixel|null
	 */
	private ?MetaPixel $meta_pixel = null;

	/**
	 * SEO meta / structured data module.
	 *
	 * @var Seo
	 */
	private Seo $seo;

	/**
	 * Yoast's gaps filled, and the sample content kept out of the index.
	 *
	 * @var SeoFallbacks
	 */
	private SeoFallbacks $seo_fallbacks;

	/**
	 * A description of its own for every towel and pillow (WooCommerce only).
	 *
	 * @var ProductCopy|null
	 */
	private ?ProductCopy $product_copy = null;

	/**
	 * Login names kept out of public view.
	 *
	 * @var UserPrivacy
	 */
	private UserPrivacy $user_privacy;

	/**
	 * JPEG copies of AVIF product photographs, for shared links.
	 *
	 * @var ShareImage
	 */
	private ShareImage $share_image;

	/**
	 * Landing pages (the SEO plan's fixed-address pages).
	 *
	 * @var Pages
	 */
	private Pages $pages;

	/**
	 * The header menu built in wp-admin, and its titles' translation.
	 *
	 * @var NavMenu
	 */
	private NavMenu $nav_menu;

	/**
	 * The page templates from templates/ rather than the theme root.
	 *
	 * @var Templates
	 */
	private Templates $templates;

	/**
	 * Magične krpice (WooCommerce only).
	 *
	 * @var Cloths|null
	 */
	private ?Cloths $cloths = null;

	/**
	 * Cuddle Puff jastuci (WooCommerce only).
	 *
	 * @var Pillows|null
	 */
	private ?Pillows $pillows = null;

	/**
	 * Dugi peškiri (WooCommerce only).
	 *
	 * @var LongTowels|null
	 */
	private ?LongTowels $long_towels = null;

	/**
	 * The Dugonja long pillow, one product with four friends (WooCommerce only).
	 *
	 * @var Dugonja|null
	 */
	private ?Dugonja $dugonja = null;

	/**
	 * Towels shipped after the seeder, created once each (WooCommerce only).
	 *
	 * @var NewTowels|null
	 */
	private ?NewTowels $new_towels = null;

	/**
	 * Vocabulary changes carried into seeded database text (WooCommerce only).
	 *
	 * @var Wording|null
	 */
	private ?Wording $wording = null;

	/**
	 * The penguin towel as one product in six colours (WooCommerce only).
	 *
	 * @var PenguinColours|null
	 */
	private ?PenguinColours $penguin_colours = null;

	/**
	 * The "Porodica pingvina" package (WooCommerce only).
	 *
	 * @var PenguinFamily|null
	 */
	private ?PenguinFamily $penguin_family = null;

	/**
	 * Sizes carried into seeded descriptions (WooCommerce only).
	 *
	 * @var Sizes|null
	 */
	private ?Sizes $sizes = null;

	/**
	 * Poklon paketi (WooCommerce only).
	 *
	 * @var GiftBundles|null
	 */
	private ?GiftBundles $gift_bundles = null;

	/**
	 * A bundle's contents picked on its page, carried to the cart and the
	 * order (WooCommerce only).
	 *
	 * @var GiftBundlePicker|null
	 */
	private ?GiftBundlePicker $gift_bundle_picker = null;

	/**
	 * Sold-out products kept out of the cart, packed or not (WooCommerce only).
	 *
	 * @var Stock|null
	 */
	private ?Stock $stock = null;

	/**
	 * Stock reduced and restored for towels and bundle parts packed inside an
	 * order line (WooCommerce only).
	 *
	 * @var PackedStock|null
	 */
	private ?PackedStock $packed_stock = null;

	/**
	 * Promo clips in the product gallery (WooCommerce only).
	 *
	 * @var ProductVideos|null
	 */
	private ?ProductVideos $product_videos = null;

	/**
	 * One hub per line: the landing page, not the category (WooCommerce only).
	 *
	 * @var CategoryHubs|null
	 */
	private ?CategoryHubs $category_hubs = null;

	/**
	 * The shop page and its cards: one card per design (WooCommerce only).
	 *
	 * @var ShopLoop|null
	 */
	private ?ShopLoop $shop_loop = null;

	/**
	 * Bundle ⇄ part links and the related-products ring (WooCommerce only).
	 *
	 * @var ProductLinks|null
	 */
	private ?ProductLinks $product_links = null;

	/**
	 * "Crni petak": gifts in the cart that grow with the order (WooCommerce
	 * only).
	 *
	 * @var BlackFriday|null
	 */
	private ?BlackFriday $black_friday = null;

	/**
	 * The cart as a panel from the right (WooCommerce only).
	 *
	 * @var MiniCart|null
	 */
	private ?MiniCart $mini_cart = null;

	/**
	 * Badges in the checkout's title row (WooCommerce only).
	 *
	 * @var CheckoutAssurance|null
	 */
	private ?CheckoutAssurance $checkout_assurance = null;

	/**
	 * Brand, shipping and returns on the Product structured data (WooCommerce only).
	 *
	 * @var ProductSchema|null
	 */
	private ?ProductSchema $product_schema = null;

	/**
	 * Constructor — builds and injects every sub-module.
	 *
	 * @param string $text_domain Theme text domain.
	 */
	public function __construct( string $text_domain ) {
		$this->text_domain = $text_domain;

		// Core modules (always present).
		$this->setup  = new Setup( $this->text_domain );
		$this->assets = new Assets( $this->text_domain, get_template_directory(), get_template_directory_uri() );
		$this->seo    = new Seo( new Catalog() );
		$this->pages  = new Pages();

		$this->seo_fallbacks = new SeoFallbacks();
		$this->user_privacy  = new UserPrivacy();
		$this->share_image   = new ShareImage();

		// After Pages: the menu it seeds points at those pages.
		$this->nav_menu = new NavMenu();

		// front-page.php, page-{slug}.php and the rest live in templates/.
		$this->templates = new Templates();

		// Conditional WooCommerce module.
		if ( class_exists( 'WooCommerce' ) ) {
			$this->woocommerce    = new WooCommerce( $this->text_domain, new Catalog() );
			$this->bundle_pricing = new BundlePricing( $this->text_domain, new Catalog() );

			// The pill quotes the package pricing rather than recomputing it,
			// so the two can never disagree about what one more towel costs.
			$this->floating_cart = new FloatingCart( $this->text_domain, $this->bundle_pricing );

			// Same rule as the pill: the offer quotes BundlePricing's plan
			// rather than working out a second opinion on what a towel costs.
			$this->upsell = new Upsell( $this->text_domain, $this->bundle_pricing, new Catalog() );

			$this->shop_strings = new ShopStrings();

			// The magične krpice: their own category and price, outside the
			// towel packages.
			$this->cloths = new Cloths();

			// Same for the Cuddle Puff pillows and the long towels: each in
			// its own category, none of them a motif or part of a 2+1.
			$this->pillows     = new Pillows();
			$this->long_towels = new LongTowels();

			// The Dugonja: one variable product in the pillows' category, a
			// friend per variation, picked by its head.
			$this->dugonja = new Dugonja();

			// Towels added after the seeder: filed under the towel category,
			// so register_towel() makes each one a motif.
			$this->new_towels = new NewTowels();

			// "Peškirići" became "peškiri": the same swap, once, in the alt
			// text and descriptions the seeders wrote to the database.
			$this->wording = new Wording();

			// The sizes the shop has stated, added once to the descriptions the
			// seeders wrote to the database.
			$this->sizes = new Sizes();

			// Then a description of its own for every towel and pillow, in
			// place of the shared ones.
			$this->product_copy = new ProductCopy();

			// The penguin in six colours, and the box with all six.
			$this->penguin_colours = new PenguinColours();
			$this->penguin_family  = new PenguinFamily();

			// The gift bundles: fixed combinations of the above, each one
			// product at one price, in a category of their own.
			$this->gift_bundles = new GiftBundles();

			// Each part of a bundle swapped like for like on its page — another
			// colour, another towel shape — and the pick packed as chosen.
			$this->gift_bundle_picker = new GiftBundlePicker();

			// A product marked out of stock is "Rasprodato": not on its own,
			// not in a builder package, not in a gift bundle.
			$this->stock = new Stock( new Catalog() );

			// A towel in a builder package and a part of a gift bundle leave
			// the shelf with the order, and come back when it is cancelled.
			$this->packed_stock = new PackedStock();

			// A towel's promo clip, as the last slide of its own gallery.
			$this->product_videos = new ProductVideos();

			// Breadcrumbs and category links lead to the landing pages.
			$this->category_hubs = new CategoryHubs();

			// One card per design in the shop, a range line over its name,
			// the ranges above the loop.
			$this->shop_loop = new ShopLoop();

			// A bundle links its parts, a part its bundles; related products
			// walk the category ring instead of a shuffle.
			$this->product_links = new ProductLinks();

			// Crni petak. Measured on the package pricing's number, so a gift
			// step and the free-delivery bar always read the same cart alike.
			$this->black_friday = new BlackFriday( $this->bundle_pricing );

			// The cart pill and the header's cart icon open this instead of
			// /cart/. It quotes the offer, the pill and the gift ladder rather
			// than working any of them out again.
			$this->mini_cart = new MiniCart( $this->upsell, $this->floating_cart, $this->black_friday );

			// Registers a cron hook, so it has to be constructed on every
			// request — including the one cron itself fires — not only where
			// the shop renders.
			$this->review_request = new ReviewRequest( $this->text_domain );

			// Reading the pooled list is static; this instance exists only to
			// drop the cache when a review is approved, edited or removed.
			$this->reviews = new Reviews();

			$this->meta_pixel = new MetaPixel();

			// How paying and delivery work, in the checkout's title row.
			$this->checkout_assurance = new CheckoutAssurance();

			// What Search Console's merchant listings report found missing.
			$this->product_schema = new ProductSchema();
		} else {
			$this->register_missing_woocommerce_notice();
		}
	}

	/**
	 * Register an admin notice warning that WooCommerce is required but inactive.
	 *
	 * Prevents fatal errors on installs without WooCommerce while still nudging
	 * the administrator to install it.
	 *
	 * @return void
	 */
	private function register_missing_woocommerce_notice(): void {
		add_action(
			'admin_notices',
			function (): void {
				if ( ! current_user_can( 'activate_plugins' ) ) {
					return;
				}

				printf(
					'<div class="notice notice-warning"><p>%s</p></div>',
					esc_html__( 'CosyPaw recommends the WooCommerce plugin. Shop features are disabled until it is installed and active.', 'cosypaw' )
				);
			}
		);
	}
}
