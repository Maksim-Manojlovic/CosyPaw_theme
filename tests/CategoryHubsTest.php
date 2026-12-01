<?php
/**
 * Unit tests for CategoryHubs: the landing page as each line's hub.
 *
 * @package CosyPaw\Tests
 */

declare(strict_types=1);

namespace {
	if ( ! class_exists( 'WP_Term' ) ) {
		/**
		 * Minimal WP_Term (same shape as SeoFallbacksTest's).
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
	use Theme\CategoryHubs;

	if ( ! defined( 'ABSPATH' ) ) {
		define( 'ABSPATH', __DIR__ . '/' );
	}

		require_once dirname( __DIR__ ) . '/inc/CategoryHubs.php';

	final class CategoryHubsTest extends TestCase {

		/**
		 * Landing pages that exist in this test, Pages::REGISTRY key => URL.
		 *
		 * @var array<string,string>
		 */
		private array $pages = array();

		/**
		 * A CategoryHubs over this test's landing pages.
		 *
		 * @return CategoryHubs
		 */
		private function hubs(): CategoryHubs {
			return new CategoryHubs( fn( string $key ): string => $this->pages[ $key ] ?? '' );
		}

		protected function setUp(): void {
			parent::setUp();
			Monkey\setUp();
			Functions\stubTranslationFunctions();

			// Landing pages that exist in this test, by Pages::REGISTRY key.
			$this->pages = array(
				'motivi'  => 'https://cosypaw.test/deciji-peskiri-sa-motivima-zivotinja/',
				'jastuci' => 'https://cosypaw.test/cuddle-puff-jastuci/',
				'paketi'  => 'https://cosypaw.test/poklon-paketi/',
			);

			Functions\stubs(
				array(
					'add_filter'         => true,
					'add_action'         => true,
					'remove_filter'      => true,
					'untrailingslashit'  => static fn( string $s ): string => rtrim( $s, '/' ),
				)
			);

			Functions\when( 'get_term_by' )->alias( static fn( string $field, string $slug ) => self::term( $slug ) );
			Functions\when( 'get_term_link' )->alias( static fn( $term ): string => 'https://cosypaw.test/product-category/' . $term->slug . '/' );
		}

		protected function tearDown(): void {
			Monkey\tearDown();
			parent::tearDown();
		}

		private static function term( string $slug ): \WP_Term {
			$term          = new \WP_Term();
			$term->slug    = $slug;
			$term->name    = $slug;
			$term->term_id = crc32( $slug ) % 1000;
			return $term;
		}

		/**
		 * A redirected category links to its landing page; the gift bundles'
		 * category, a subcategory and a line without a landing page keep
		 * their own URL.
		 *
		 * @return void
		 */
		public function test_redirected_categories_link_their_landing_page(): void {
			$hubs = $this->hubs();
			$own  = 'https://x.test/own/';

			$this->assertSame( 'https://cosypaw.test/deciji-peskiri-sa-motivima-zivotinja/', $hubs->term_link( $own, self::term( 'peskiri' ), 'product_cat' ) );
			$this->assertSame( 'https://cosypaw.test/cuddle-puff-jastuci/', $hubs->term_link( $own, self::term( 'cuddle-puff-jastuci' ), 'product_cat' ) );
			$this->assertSame( $own, $hubs->term_link( $own, self::term( 'poklon-paketi' ), 'product_cat' ), 'not redirected' );
			$this->assertSame( $own, $hubs->term_link( $own, self::term( 'zivotinjice' ), 'product_cat' ), 'subcategory' );
			$this->assertSame( $own, $hubs->term_link( $own, self::term( 'magicne-krpe' ), 'product_cat' ), 'no landing page here' );
			$this->assertSame( $own, $hubs->term_link( $own, self::term( 'peskiri' ), 'product_tag' ) );
		}

		/**
		 * The breadcrumb's category crumb becomes the landing page under the
		 * footer's name — the gift bundles' too — and other crumbs stay.
		 *
		 * @return void
		 */
		public function test_breadcrumbs_lead_to_the_landing_pages(): void {
			$crumbs = ( $this->hubs() )->woocommerce_crumbs(
				array(
					array( 'Početna', 'https://cosypaw.test/' ),
					array( 'Peškiri', 'https://cosypaw.test/product-category/peskiri/' ),
					array( 'Životinjice', 'https://cosypaw.test/product-category/peskiri/zivotinjice/' ),
					array( 'Pingvin', '' ),
				)
			);

			$this->assertSame( array( 'Dečiji peškiri', 'https://cosypaw.test/deciji-peskiri-sa-motivima-zivotinja/' ), $crumbs[1] );
			$this->assertSame( 'https://cosypaw.test/product-category/peskiri/zivotinjice/', $crumbs[2][1] );
			$this->assertSame( array( 'Pingvin', '' ), $crumbs[3] );

			$gift = ( $this->hubs() )->woocommerce_crumbs( array( array( 'Poklon paketi', 'https://cosypaw.test/product-category/poklon-paketi/' ) ) );
			$this->assertSame( 'https://cosypaw.test/poklon-paketi/', $gift[0][1] );
		}

		/**
		 * Yoast's trail, by term id: same, without the term reference.
		 *
		 * @return void
		 */
		public function test_yoast_breadcrumbs_lead_to_the_landing_pages(): void {
			Functions\when( 'get_term' )->alias( static fn( int $id ) => self::term( 'cuddle-puff-jastuci' ) );

			$links = ( $this->hubs() )->yoast_crumbs(
				array(
					array( 'url' => 'https://cosypaw.test/', 'text' => 'Početna' ),
					array( 'term_id' => 5, 'url' => 'https://cosypaw.test/product-category/cuddle-puff-jastuci/', 'text' => 'Cuddle Puff jastuci' ),
				)
			);

			$this->assertSame( 'https://cosypaw.test/cuddle-puff-jastuci/', $links[1]['url'] );
			$this->assertArrayNotHasKey( 'term_id', $links[1] );
			$this->assertSame( 'https://cosypaw.test/', $links[0]['url'] );
		}

		/**
		 * Hub categories with a landing page leave the sitemap; the gift
		 * bundles' category is noindexed.
		 *
		 * @return void
		 */
		public function test_hub_categories_leave_the_sitemap_and_the_gift_one_the_index(): void {
			$ids = ( $this->hubs() )->exclude_from_sitemap( array( 1 ) );

			$this->assertSame(
				array( 1, self::term( 'peskiri' )->term_id, self::term( 'cuddle-puff-jastuci' )->term_id, self::term( 'poklon-paketi' )->term_id ),
				$ids
			);

			Functions\when( 'is_tax' )->justReturn( true );
			Functions\when( 'get_queried_object' )->justReturn( self::term( 'poklon-paketi' ) );
			$this->assertSame( 'noindex, follow', ( $this->hubs() )->robots( 'index, follow' ) );

			Functions\when( 'get_queried_object' )->justReturn( self::term( 'zivotinjice' ) );
			$this->assertSame( 'index, follow', ( $this->hubs() )->robots( 'index, follow' ) );
		}

		/**
		 * "Kategorije:" names a redirected category as its landing page; any
		 * other link is left as it is.
		 *
		 * @return void
		 */
		public function test_the_category_line_names_the_hub(): void {
			Functions\stubEscapeFunctions();

			$links = $this->hubs()->term_links(
				array(
					'<a href="https://cosypaw.test/deciji-peskiri-sa-motivima-zivotinja/" rel="tag">Peškiri</a>',
					'<a href="https://cosypaw.test/product-category/peskiri/zivotinjice/" rel="tag">Životinjice</a>',
				)
			);

			$this->assertSame( '<a href="https://cosypaw.test/deciji-peskiri-sa-motivima-zivotinja/" rel="tag">Dečiji peškiri</a>', $links[0] );
			$this->assertSame( '<a href="https://cosypaw.test/product-category/peskiri/zivotinjice/" rel="tag">Životinjice</a>', $links[1] );
		}

		/**
		 * On a product page the shop crumb becomes the product's hub and the
		 * product crumb carries the name the page prints.
		 *
		 * @return void
		 */
		public function test_a_product_trail_leads_through_its_hub(): void {
			Functions\when( 'is_singular' )->justReturn( true );
			Functions\when( 'get_queried_object_id' )->justReturn( 20 );
			Functions\when( 'wc_get_page_permalink' )->justReturn( 'https://cosypaw.test/shop/' );
			Functions\when( 'get_the_terms' )->justReturn( array( self::term( 'peskiri' ) ) );
			Functions\when( 'get_the_title' )->justReturn( 'Pingvin' );

			$links = $this->hubs()->yoast_crumbs(
				array(
					array( 'url' => 'https://cosypaw.test/', 'text' => 'Home' ),
					array( 'url' => 'https://cosypaw.test/shop/', 'text' => 'Prodavnica' ),
					array( 'url' => 'https://cosypaw.test/product/peskiric-pingvin/', 'text' => 'Penguin', 'id' => 20 ),
				)
			);

			$this->assertCount( 3, $links );
			$this->assertSame( array( 'url' => 'https://cosypaw.test/deciji-peskiri-sa-motivima-zivotinja/', 'text' => 'Dečiji peškiri' ), $links[1] );
			$this->assertSame( 'Pingvin', $links[2]['text'] );

			// A product in no hub: the shop crumb goes.
			Functions\when( 'get_the_terms' )->justReturn( array( self::term( 'paketi' ) ) );
			$links = $this->hubs()->yoast_crumbs(
				array(
					array( 'url' => 'https://cosypaw.test/', 'text' => 'Home' ),
					array( 'url' => 'https://cosypaw.test/shop/', 'text' => 'Prodavnica' ),
					array( 'url' => 'https://cosypaw.test/product/duo/', 'text' => 'Duo' ),
				)
			);
			$this->assertCount( 2, $links );
		}

		/**
		 * Every redirected category is a hub.
		 *
		 * @return void
		 */
		public function test_every_redirected_category_is_a_hub(): void {
			foreach ( CategoryHubs::REDIRECTED as $slug ) {
				$this->assertArrayHasKey( $slug, CategoryHubs::HUBS );
			}
			$this->assertNotContains( 'poklon-paketi', CategoryHubs::REDIRECTED );
		}
	}
}
