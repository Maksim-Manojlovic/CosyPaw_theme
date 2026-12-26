<?php
/**
 * Unit tests for the Yoast fallbacks and the noindex list.
 *
 * @package CosyPaw\Tests
 */

declare(strict_types=1);

namespace {
	if ( ! class_exists( 'WP_Term' ) ) {
		/**
		 * Minimal WP_Term: the slug and name are all SeoFallbacks reads, the
		 * id CategoryHubs (same stand-in, whichever test loads first).
		 */
		class WP_Term {
			public int $term_id = 0;
			public string $slug = '';
			public string $name = '';
		}
	}
}

namespace Theme\Tests {

	use Brain\Monkey;
	use Brain\Monkey\Functions;
	use PHPUnit\Framework\TestCase;
	use Theme\SeoFallbacks;

	if ( ! defined( 'ABSPATH' ) ) {
		define( 'ABSPATH', __DIR__ . '/' );
	}

	require_once dirname( __DIR__ ) . '/inc/WooCommerce.php';
	require_once dirname( __DIR__ ) . '/inc/SeoFallbacks.php';

	final class SeoFallbacksTest extends TestCase {

		protected function setUp(): void {
			parent::setUp();
			Monkey\setUp();

			Functions\stubs(
				array(
					'add_filter'        => true,
					'is_shop'           => false,
					'is_tax'            => false,
					'is_single'         => false,
					'is_page'           => false,
					'is_singular'       => false,
					'wc_get_page_id'    => 7,
					'get_terms'         => array(),
					'get_post_meta'     => '',
					'get_option'        => array(),
					'wp_strip_all_tags' => static fn( string $text ): string => strip_tags( $text ),
				)
			);
		}

		protected function tearDown(): void {
			Monkey\tearDown();
			parent::tearDown();
		}

		/**
		 * A category term, as WordPress hands it to the template.
		 *
		 * @param string $slug Slug.
		 * @param string $name Name.
		 * @return \WP_Term
		 */
		private function term( string $slug, string $name = 'Ime' ): \WP_Term {
			$term       = new \WP_Term();
			$term->slug = $slug;
			$term->name = $name;

			return $term;
		}

		/**
		 * Put the view on a product category.
		 *
		 * @param \WP_Term $term Term.
		 * @return void
		 */
		private function on_category( \WP_Term $term ): void {
			Functions\when( 'is_tax' )->alias(
				static fn( $tax = '', $slug = '' ): bool => 'product_cat' === $tax && ( '' === $slug || $slug === $term->slug )
			);
			Functions\when( 'get_queried_object' )->justReturn( $term );
		}

		/**
		 * Make the package map hold the two tiers.
		 *
		 * @return void
		 */
		private function with_package_tiers(): void {
			Functions\when( 'get_option' )->justReturn( array( 'solo' => 11, 'duo' => 12 ) );
		}

		/**
		 * Anything Yoast already has is the shop's, and wins.
		 *
		 * @return void
		 */
		public function test_a_title_and_description_yoast_has_are_left_alone_on_the_shop(): void {
			Functions\when( 'is_shop' )->justReturn( true );
			Functions\when( 'get_post_meta' )->justReturn( 'Moj naslov' );

			$fallbacks = new SeoFallbacks();

			$this->assertSame( 'Naslov iz Yoast-a', $fallbacks->title( 'Naslov iz Yoast-a' ) );
			$this->assertSame( 'Moj opis', $fallbacks->description( 'Moj opis' ) );
		}

		/**
		 * @return void
		 */
		public function test_the_shop_gets_its_own_title_and_description_when_yoast_has_none(): void {
			Functions\when( 'is_shop' )->justReturn( true );

			$fallbacks = new SeoFallbacks();

			$this->assertSame( SeoFallbacks::SHOP['title'], $fallbacks->title( 'Shop - CosyPaw' ) );
			$this->assertSame( SeoFallbacks::SHOP['description'], $fallbacks->description( '' ) );
		}

		/**
		 * @return void
		 */
		public function test_a_known_category_gets_its_copy_and_an_unknown_one_is_built_from_its_name(): void {
			$fallbacks = new SeoFallbacks();

			$this->on_category( $this->term( 'magicne-krpe', 'Magične krpe' ) );
			$this->assertSame( SeoFallbacks::CATEGORIES['magicne-krpe']['title'], $fallbacks->title( 'Magične krpe - CosyPaw' ) );
			$this->assertSame( SeoFallbacks::CATEGORIES['magicne-krpe']['description'], $fallbacks->description( '' ) );

			$this->on_category( $this->term( 'nova-linija', 'Nova linija' ) );
			$this->assertSame( 'Nova linija | CosyPaw', $fallbacks->title( 'Nova linija - CosyPaw' ) );
			$this->assertStringStartsWith( 'Nova linija: CosyPaw', $fallbacks->description( '' ) );
		}

		/**
		 * @return void
		 */
		public function test_every_fallback_fits_in_a_snippet(): void {
			$all = SeoFallbacks::CATEGORIES + array( 'shop' => SeoFallbacks::SHOP );

			foreach ( $all as $slug => $copy ) {
				$this->assertLessThanOrEqual( 160, mb_strlen( $copy['description'] ), $slug );
				$this->assertLessThanOrEqual( 65, mb_strlen( $copy['title'] ), $slug );
			}
		}

		/**
		 * @return void
		 */
		public function test_a_product_without_a_description_borrows_its_short_description(): void {
			Functions\when( 'is_singular' )->alias( static fn( $type = '' ): bool => 'product' === $type );
			Functions\when( 'get_queried_object_id' )->justReturn( 55 );
			Functions\when( 'has_excerpt' )->justReturn( true );
			Functions\when( 'get_the_excerpt' )->justReturn( '<p>Mekani   peškir sa alkom.</p>' );

			$this->assertSame( 'Mekani peškir sa alkom.', ( new SeoFallbacks() )->description( '' ) );
		}

		/**
		 * @return void
		 */
		public function test_anywhere_else_the_description_stays_empty_and_the_title_untouched(): void {
			$this->assertSame( '', ( new SeoFallbacks() )->description( '' ) );
			$this->assertSame( 'Naslov', ( new SeoFallbacks() )->title( 'Naslov' ) );
		}

		/**
		 * @return void
		 */
		public function test_the_sample_post_and_page_are_noindexed(): void {
			$fallbacks = new SeoFallbacks();

			Functions\when( 'is_single' )->alias( static fn( $slug = '' ): bool => 'hello-world' === $slug );
			$this->assertSame( 'noindex, follow', $fallbacks->robots( 'index, follow' ) );

			Functions\when( 'is_single' )->justReturn( false );
			Functions\when( 'is_page' )->alias( static fn( $slug = '' ): bool => 'sample-page' === $slug );
			$this->assertSame( 'noindex, follow', $fallbacks->robots( 'index, follow' ) );
		}

		/**
		 * The builder's own page repeats the front page's builder: for buyers,
		 * not for search.
		 *
		 * @return void
		 */
		public function test_the_builder_page_is_noindexed(): void {
			Functions\when( 'is_page' )->alias( static fn( $slug = '' ): bool => 'napravi-paket' === $slug );

			$this->assertSame( 'noindex, follow', ( new SeoFallbacks() )->robots( 'index, follow' ) );
		}

		/**
		 * @return void
		 */
		public function test_the_package_tiers_and_their_category_are_noindexed_but_other_products_are_not(): void {
			$this->with_package_tiers();
			Functions\when( 'is_singular' )->alias( static fn( $type = '' ): bool => 'product' === $type );
			$fallbacks = new SeoFallbacks();

			Functions\when( 'get_queried_object_id' )->justReturn( 12 );
			$this->assertSame( 'noindex, follow', $fallbacks->robots( 'index, follow' ) );

			Functions\when( 'get_queried_object_id' )->justReturn( 99 );
			$this->assertSame( 'index, follow', $fallbacks->robots( 'index, follow' ) );

			Functions\when( 'is_singular' )->justReturn( false );
			$this->on_category( $this->term( 'paketi', 'Paketi' ) );
			$this->assertSame( 'noindex, follow', $fallbacks->robots( 'index, follow' ) );

			$this->on_category( $this->term( 'zivotinjice', 'Životinjice' ) );
			$this->assertSame( 'index, follow', $fallbacks->robots( 'index, follow' ) );
		}

		/**
		 * @return void
		 */
		public function test_the_sitemap_drops_the_sample_content_and_the_package_tiers(): void {
			$this->with_package_tiers();
			Functions\when( 'get_page_by_path' )->alias(
				static fn( string $path ): object => (object) array( 'ID' => 'hello-world' === $path ? 1 : 2 )
			);

			// 7: the WooCommerce pages (shop, cart, checkout, account) — one id in the stub.
			$this->assertSame( array( 5, 1, 2, 7, 11, 12 ), ( new SeoFallbacks() )->exclude_from_sitemap( array( 5 ) ) );
		}

		/**
		 * A category with fewer than THIN_CATEGORY products is noindexed and
		 * leaves the sitemap; one with enough stays.
		 *
		 * @return void
		 */
		public function test_a_thin_category_is_noindexed_and_leaves_the_sitemap(): void {
			$thin = new class() extends \WP_Term {
				public int $count = 1;
			};
			$thin->slug    = 'cvetici-i-listici';
			$thin->term_id = 31;

			$full = new class() extends \WP_Term {
				public int $count = 8;
			};
			$full->slug    = 'zivotinjice';
			$full->term_id = 32;

			$fallbacks = new SeoFallbacks();

			$this->on_category( $thin );
			$this->assertSame( 'noindex, follow', $fallbacks->robots( 'index, follow' ) );

			$this->on_category( $full );
			$this->assertSame( 'index, follow', $fallbacks->robots( 'index, follow' ) );

			Functions\when( 'get_term_by' )->justReturn( false );
			Functions\when( 'get_terms' )->justReturn( array( $thin, $full ) );
			$this->assertSame( array( 31 ), $fallbacks->exclude_terms_from_sitemap( array() ) );
		}

		/**
		 * The shop is a catch-all the landing pages do better: noindexed.
		 *
		 * @return void
		 */
		public function test_the_shop_is_noindexed(): void {
			Functions\when( 'is_shop' )->justReturn( true );

			$this->assertSame( 'noindex, follow', ( new SeoFallbacks() )->robots( 'index, follow' ) );
		}

		/**
		 * The package tiers' category leaves the category sitemap.
		 *
		 * @return void
		 */
		public function test_the_package_category_leaves_the_sitemap(): void {
			Functions\when( 'get_term_by' )->justReturn( (object) array( 'term_id' => 42 ) );
			$this->assertSame( array( 3, 42 ), ( new SeoFallbacks() )->exclude_terms_from_sitemap( array( 3 ) ) );

			Functions\when( 'get_term_by' )->justReturn( false );
			$this->assertSame( array( 3 ), ( new SeoFallbacks() )->exclude_terms_from_sitemap( array( 3 ) ) );
		}

		/**
		 * The shop also reaches the sitemap as the product archive; other
		 * archives stay.
		 *
		 * @return void
		 */
		public function test_the_shop_archive_leaves_the_sitemap(): void {
			$fallbacks = new SeoFallbacks();

			$this->assertFalse( $fallbacks->drop_shop_archive( 'https://example.test/shop/', 'product' ) );
			$this->assertSame( 'https://example.test/blog/', $fallbacks->drop_shop_archive( 'https://example.test/blog/', 'post' ) );
		}

		/**
		 * Yoast's second, empty "User-agent: *" group is dropped; its comments
		 * and the Sitemap line stay, and a single group is left alone.
		 *
		 * @return void
		 */
		public function test_robots_txt_keeps_one_group(): void {
			$wp    = "User-agent: *\nDisallow: /*?add-to-cart=\nDisallow: /wp-admin/\nAllow: /wp-admin/admin-ajax.php\n\n";
			$yoast = "# START YOAST BLOCK\n# ---------------------------\nUser-agent: *\nDisallow:\n\nSitemap: https://cosypaw.rs/sitemap_index.xml\n# ---------------------------\n# END YOAST BLOCK";

			$out = ( new SeoFallbacks() )->robots_txt( $wp . $yoast );

			$this->assertSame( 1, substr_count( $out, 'User-agent: *' ) );
			$this->assertStringContainsString( 'Disallow: /*?add-to-cart=', $out );
			$this->assertStringContainsString( 'Sitemap: https://cosypaw.rs/sitemap_index.xml', $out );
			$this->assertDoesNotMatchRegularExpression( '/^Disallow:\s*$/m', $out );

			$this->assertSame( $wp, ( new SeoFallbacks() )->robots_txt( $wp ) );
		}
	}
}
