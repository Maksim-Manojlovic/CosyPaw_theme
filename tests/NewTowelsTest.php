<?php
/**
 * Unit tests for \Theme\NewTowels — towels the theme creates after the seeder.
 *
 * @package CosyPaw\Tests
 */

declare(strict_types=1);

namespace {
	if ( ! class_exists( 'WP_Post' ) ) {
		/**
		 * Minimal WP_Post: an id is all NewTowels::ensure() reads.
		 */
		class WP_Post {
			public int $ID;

			public function __construct( int $id ) {
				$this->ID = $id;
			}
		}
	}

	if ( ! class_exists( 'WC_Product_Simple' ) ) {
		/**
		 * Records what was set and hands out ids on save.
		 */
		class WC_Product_Simple {
			/** @var array<int,array<string,mixed>> Saved products, id => props. */
			public static array $saved = array();

			/** @var array<string,mixed> */
			public array $props = array();

			private int $id = 0;

			public function __call( string $method, array $args ) {
				if ( 0 === strpos( $method, 'set_' ) ) {
					$this->props[ substr( $method, 4 ) ] = $args[0];
				}
				return null;
			}

			public function save(): int {
				if ( 0 === $this->id ) {
					$this->id = 500 + count( self::$saved );
				}
				self::$saved[ $this->id ] = $this->props;

				return $this->id;
			}
		}
	}
}

namespace Theme\Tests {

	use Brain\Monkey;
	use Brain\Monkey\Functions;
	use PHPUnit\Framework\TestCase;
	use Theme\Catalog;
	use Theme\NewTowels;
	use Theme\WooCommerce;

	if ( ! defined( 'ABSPATH' ) ) {
		define( 'ABSPATH', __DIR__ . '/' );
	}
	if ( ! defined( 'OBJECT' ) ) {
		define( 'OBJECT', 'OBJECT' );
	}

	require_once __DIR__ . '/stubs.php';
	require_once dirname( __DIR__ ) . '/inc/Catalog.php';
	require_once dirname( __DIR__ ) . '/inc/WooCommerce.php';
	require_once dirname( __DIR__ ) . '/inc/NewTowels.php';

	final class NewTowelsTest extends TestCase {

		/** @var array<string,mixed> */
		private array $options = array();

		/** @var array<int,array<string,string>> */
		private array $meta = array();

		/** @var array<string,int> Category slug => term id. */
		private array $terms = array();

		/** @var array<int,string> Post id => status. */
		private array $status = array();

		/** @var array<string,int> Slug => existing product id. */
		private array $slugs = array();

		protected function setUp(): void {
			parent::setUp();
			Monkey\setUp();

			\WC_Product_Simple::$saved = array();
			$this->options             = array();
			$this->meta                = array();
			$this->status              = array();
			$this->slugs               = array();
			$this->terms               = array(
				'peskiri'           => 17,
				'zivotinjice'       => 20,
				'zalogajcici'       => 21,
				'cvetici-i-listici' => 22,
			);

			Functions\stubTranslationFunctions();
			Functions\stubs(
				array(
					'add_action'             => true,
					'is_wp_error'            => false,
					'current_user_can'       => true,
					'get_template_directory' => '/nonexistent-theme',
				)
			);

			Functions\when( 'get_term_by' )->alias( fn( string $field, string $slug ) => isset( $this->terms[ $slug ] ) ? (object) array( 'term_id' => $this->terms[ $slug ] ) : false );
			Functions\when( 'get_option' )->alias( fn( string $name, $fallback = false ) => $this->options[ $name ] ?? $fallback );
			Functions\when( 'update_option' )->alias(
				function ( string $name, $value ): bool {
					$this->options[ $name ] = $value;
					return true;
				}
			);
			Functions\when( 'update_post_meta' )->alias(
				function ( int $id, string $key, $value ): bool {
					$this->meta[ $id ][ $key ] = (string) $value;
					return true;
				}
			);
			Functions\when( 'get_post' )->alias( fn( int $id ) => isset( $this->status[ $id ] ) ? new \WP_Post( $id ) : null );
			Functions\when( 'get_post_status' )->alias( fn( int $id ) => $this->status[ $id ] ?? false );
			Functions\when( 'get_page_by_path' )->alias( fn( string $slug ) => isset( $this->slugs[ $slug ] ) ? new \WP_Post( $this->slugs[ $slug ] ) : null );
		}

		protected function tearDown(): void {
			Monkey\tearDown();
			parent::tearDown();
		}

		/**
		 * Every towel is a published towel at the single-towel price, under
		 * the towel category and its subcategory, with its Yoast fields.
		 *
		 * @return void
		 */
		public function test_each_towel_is_filed_as_a_towel_with_its_subcategory(): void {
			$this->assertSame( count( NewTowels::ITEMS ), ( new NewTowels() )->ensure() );

			$saved = array_values( \WC_Product_Simple::$saved );
			$this->assertCount( count( NewTowels::ITEMS ), $saved );

			$subs = array_values( array_map( fn( array $item ): int => $this->terms[ $item['subcategory'] ], NewTowels::ITEMS ) );
			foreach ( $saved as $i => $props ) {
				$this->assertSame( array( 17, $subs[ $i ] ), $props['category_ids'] );
				$this->assertSame( (string) Catalog::UNIT_PRICE, $props['regular_price'] );
				$this->assertSame( 'publish', $props['status'] );
			}

			foreach ( array_keys( \WC_Product_Simple::$saved ) as $id ) {
				$this->assertNotSame( '', $this->meta[ $id ]['_yoast_wpseo_title'] );
				$this->assertNotSame( '', $this->meta[ $id ]['_yoast_wpseo_metadesc'] );
			}

			$this->assertSame( array_keys( NewTowels::ITEMS ), array_keys( $this->options[ NewTowels::MAP_OPTION ] ) );
		}

		/**
		 * A missing subcategory leaves the towel under the towel category alone,
		 * which is what register_towel() looks for.
		 *
		 * @return void
		 */
		public function test_a_missing_subcategory_still_files_it_as_a_towel(): void {
			unset( $this->terms['zivotinjice'] );

			( new NewTowels() )->ensure();

			$this->assertSame( array( 17 ), reset( \WC_Product_Simple::$saved )['category_ids'] );
		}

		/**
		 * Without the towel category nothing is created: a product outside it
		 * would never become a motif.
		 *
		 * @return void
		 */
		public function test_nothing_without_the_towel_category(): void {
			unset( $this->terms['peskiri'] );

			$this->assertSame( 0, ( new NewTowels() )->ensure() );
			$this->assertSame( array(), \WC_Product_Simple::$saved );
		}

		/**
		 * A towel already on sale under the same slug is adopted; a draft under
		 * it is not, so the towel still goes live.
		 *
		 * @return void
		 */
		public function test_a_published_product_is_adopted_a_draft_is_not(): void {
			$this->slugs  = array(
				'zuta-lala' => 90,
				'tresnja'   => 91,
			);
			$this->status = array(
				90 => 'publish',
				91 => 'draft',
			);

			$this->assertSame( count( NewTowels::ITEMS ) - 1, ( new NewTowels() )->ensure() );
			$this->assertSame( 90, $this->options[ NewTowels::MAP_OPTION ]['zuta-lala'] );
			$this->assertNotSame( 91, $this->options[ NewTowels::MAP_OPTION ]['tresnja'] );
		}

		/**
		 * The Trešnja takes the seed motif's key when the product behind it is
		 * gone, replacing the key register_towel() gave it.
		 *
		 * @return void
		 */
		public function test_the_cherry_takes_back_its_seed_motif(): void {
			// The Trešnja is the fourth product saved: id 503. register_towel()
			// has already mapped it under a key of its own when ensure() looks.
			$this->options[ WooCommerce::PRODUCT_MAP_OPTION ] = array(
				'zirafa'      => 16,
				'tresnja'     => 40, // Deleted long ago.
				'tresnja-503' => 503,
			);

			( new NewTowels() )->ensure();
			$map = $this->options[ WooCommerce::PRODUCT_MAP_OPTION ];

			$this->assertSame( 503, $this->options[ NewTowels::MAP_OPTION ]['tresnja'] );
			$this->assertSame( 16, $map['zirafa'] );
			$this->assertSame( 503, $map['tresnja'] );
			$this->assertArrayNotHasKey( 'tresnja-503', $map );
		}

		/**
		 * A Trešnja still on sale keeps its key.
		 *
		 * @return void
		 */
		public function test_a_cherry_on_sale_keeps_its_key(): void {
			$this->status = array( 40 => 'publish' );
			$this->options[ WooCommerce::PRODUCT_MAP_OPTION ] = array( 'tresnja' => 40 );

			( new NewTowels() )->ensure();

			$this->assertSame( 40, $this->options[ WooCommerce::PRODUCT_MAP_OPTION ]['tresnja'] );
		}

		/**
		 * A shop at version 1 already has the first four: the next run adds
		 * the rest, and the biscuit and the cheese take back their seed motifs.
		 *
		 * @return void
		 */
		public function test_version_two_adds_only_the_new_towels(): void {
			$this->options[ NewTowels::OPTION ]     = 1;
			$this->options[ NewTowels::MAP_OPTION ] = array(
				'zeka-sa-cvetom' => 443,
				'zuta-lala'      => 445,
				'pastelni-cvet'  => 447,
				'tresnja'        => 449,
			);
			$this->status = array_fill_keys( array( 443, 445, 447, 449 ), 'publish' );
			$this->options[ WooCommerce::PRODUCT_MAP_OPTION ] = array( 'tresnja' => 449 );

			( new NewTowels() )->maybe_ensure();

			$names = array_column( \WC_Product_Simple::$saved, 'name' );
			$this->assertSame( array( 'Biskvit', 'Sir', 'Zeka u haljinici' ), $names );

			$map = $this->options[ WooCommerce::PRODUCT_MAP_OPTION ];
			$this->assertSame( 449, $map['tresnja'] );
			$this->assertSame( $this->options[ NewTowels::MAP_OPTION ]['biskvit'], $map['biskvit'] );
			$this->assertSame( $this->options[ NewTowels::MAP_OPTION ]['sir'], $map['sir'] );
			$this->assertSame( 2, $this->options[ NewTowels::OPTION ] );
		}

		/**
		 * Once per version, and not for someone who cannot publish products.
		 *
		 * @return void
		 */
		public function test_it_runs_once_per_version(): void {
			$towels = new NewTowels();
			$towels->maybe_ensure();
			$towels->maybe_ensure();

			$this->assertCount( count( NewTowels::ITEMS ), \WC_Product_Simple::$saved );
			$this->assertSame( NewTowels::VERSION, $this->options[ NewTowels::OPTION ] );
		}

		/**
		 * Every item has a photograph that ships with the theme, alt text, a
		 * name kept clear of the character it might be mistaken for, a known
		 * seed motif if it names one, and Yoast fields within the lengths
		 * search results show.
		 *
		 * @return void
		 */
		public function test_every_item_is_complete(): void {
			$dir   = dirname( __DIR__ ) . '/' . NewTowels::IMAGE_DIR;
			$seeds = ( new Catalog() )->seed_ids();

			foreach ( NewTowels::ITEMS as $key => $item ) {
				$this->assertFileExists( $dir . $item['image'], $key );
				$this->assertArrayHasKey( $item['subcategory'], $this->terms, $key );
				foreach ( array( 'name', 'slug', 'alt', 'short' ) as $field ) {
					$this->assertNotSame( '', $item[ $field ], $key . ' ' . $field );
				}
				foreach ( array( 'name', 'slug', 'alt', 'short', 'seo_title', 'seo_description' ) as $field ) {
					$this->assertStringNotContainsStringIgnoringCase( 'miffy', $item[ $field ], $key );
				}
				$this->assertStringNotContainsString( '—', $item['short'], $key );
				$this->assertLessThanOrEqual( 65, mb_strlen( $item['seo_title'] ), $key );
				$this->assertLessThanOrEqual( 160, mb_strlen( $item['seo_description'] ), $key );
				if ( isset( $item['motif'] ) ) {
					$this->assertContains( $item['motif'], $seeds, $key );
				}
			}
		}
	}
}
