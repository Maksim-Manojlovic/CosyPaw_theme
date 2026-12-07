<?php
/**
 * Unit tests for the magične krpice.
 *
 * @package CosyPaw\Tests
 */

declare(strict_types=1);

namespace {
	if ( ! class_exists( 'WP_Post' ) ) {
		/**
		 * Minimal WP_Post: an id is all Cloths::ensure() reads. Kept the
		 * same shape as the one in stubs.php, whichever loads first.
		 */
		class WP_Post {
			public int $ID;

			public string $post_status = 'publish';

			public function __construct( int $id ) {
				$this->ID = $id;
			}
		}
	}

	if ( ! class_exists( 'WC_Product_Simple' ) ) {
		/**
		 * Just enough of WC_Product_Simple for Cloths::ensure(): records what
		 * was set and hands out ids on save.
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
	use Theme\Cloths;

	if ( ! defined( 'ABSPATH' ) ) {
		define( 'ABSPATH', __DIR__ . '/' );
	}
	if ( ! defined( 'OBJECT' ) ) {
		define( 'OBJECT', 'OBJECT' );
	}

	require_once __DIR__ . '/stubs.php';
	require_once dirname( __DIR__ ) . '/inc/Stock.php';
	require_once dirname( __DIR__ ) . '/inc/ProductLine.php';
	require_once dirname( __DIR__ ) . '/inc/Cloths.php';

	final class ClothsTest extends TestCase {

		/** @var array<string,mixed> */
		private array $options = array();

		/** @var array<string,object> Products findable by slug. */
		private array $by_slug = array();

		/** @var array<int,array<string,string>> */
		private array $meta = array();

		protected function setUp(): void {
			parent::setUp();
			Monkey\setUp();

			\WC_Product_Simple::$saved = array();
			$this->options             = array();
			$this->by_slug             = array();
			$this->meta                = array();

			Functions\stubTranslationFunctions();
			Functions\stubs(
				array(
					'add_action'             => true,
					'add_filter'             => true,
					'is_wp_error'            => false,
					'current_user_can'       => true,
					'get_template_directory' => '/nonexistent-theme',
					'get_post'               => null,
					'get_post_thumbnail_id'  => 0,
				)
			);

			Functions\when( 'get_term_by' )->justReturn( (object) array( 'term_id' => 42 ) );
			Functions\when( 'get_page_by_path' )->alias( fn( string $slug ) => $this->by_slug[ $slug ] ?? null );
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
		}

		protected function tearDown(): void {
			Monkey\tearDown();
			parent::tearDown();
		}

		/**
		 * Both cloths and the set are created in their own category at their
		 * launch prices, with the Yoast fields, and never in the towel category.
		 *
		 * @return void
		 */
		public function test_it_creates_both_cloths_and_the_set_outside_the_towel_category(): void {
			$this->assertSame( 3, ( new Cloths() )->ensure() );

			$this->assertCount( 3, \WC_Product_Simple::$saved );
			foreach ( \WC_Product_Simple::$saved as $id => $props ) {
				$this->assertSame( array( 42 ), $props['category_ids'] );
				$this->assertSame( 'publish', $props['status'] );
				$this->assertNotSame( '', $this->meta[ $id ]['_yoast_wpseo_title'] );
				$this->assertNotSame( '', $this->meta[ $id ]['_yoast_wpseo_metadesc'] );
			}

			$map = $this->options[ Cloths::MAP_OPTION ];
			$this->assertSame( array( 'avokado-limeta', 'avokado-zalfija', Cloths::SET ), array_keys( $map ) );
			$this->assertSame( (string) Cloths::PRICE, \WC_Product_Simple::$saved[ $map['avokado-limeta'] ]['regular_price'] );
			$this->assertSame( (string) Cloths::PRICE, \WC_Product_Simple::$saved[ $map['avokado-zalfija'] ]['regular_price'] );
			$this->assertSame( (string) Cloths::SET_PRICE, \WC_Product_Simple::$saved[ $map[ Cloths::SET ] ]['regular_price'] );
		}

		/**
		 * The set shows the photographs the cloths it holds already have — the
		 * first as its image, the other in its gallery — rather than importing
		 * another copy.
		 *
		 * @return void
		 */
		public function test_the_set_reuses_the_photographs_of_the_cloths_it_holds(): void {
			$this->by_slug['magicna-krpa-kruska']  = new \WP_Post( 77 );
			$this->by_slug['magicna-krpa-avokado'] = new \WP_Post( 78 );
			Functions\when( 'get_post_thumbnail_id' )->alias( static fn( int $id ): int => array( 77 => 11, 78 => 12 )[ $id ] ?? 0 );

			$this->assertSame( 1, ( new Cloths() )->ensure() );

			$set = \WC_Product_Simple::$saved[ $this->options[ Cloths::MAP_OPTION ][ Cloths::SET ] ];
			$this->assertSame( 11, $set['image_id'] );
			$this->assertSame( array( 12 ), $set['gallery_image_ids'] );
		}

		/**
		 * A cloth the shop already made under the same slug is adopted, not
		 * duplicated.
		 *
		 * @return void
		 */
		public function test_it_adopts_a_product_that_already_has_the_slug(): void {
			$this->by_slug['magicna-krpa-kruska'] = new \WP_Post( 77 );

			$this->assertSame( 2, ( new Cloths() )->ensure() );
			$this->assertSame( 77, $this->options[ Cloths::MAP_OPTION ]['avokado-limeta'] );
		}

		/**
		 * Once an install is at the current version, a cloth deleted in
		 * wp-admin stays deleted.
		 *
		 * @return void
		 */
		public function test_it_runs_once_per_version(): void {
			$cloths = new Cloths();
			$cloths->maybe_ensure();
			$this->assertCount( 3, \WC_Product_Simple::$saved );

			\WC_Product_Simple::$saved = array();
			$cloths->maybe_ensure();
			$this->assertSame( array(), \WC_Product_Simple::$saved );
		}

		/**
		 * The cloths' copy leads with "magična krpa za stakla": a field is
		 * replaced only while it still holds what the theme wrote before.
		 *
		 * @return void
		 */
		public function test_reword_replaces_only_untouched_fields(): void {
			$this->options[ Cloths::MAP_OPTION ] = array( 'avokado-limeta' => 31 );

			$posts = array();
			Functions\when( 'get_post' )->alias(
				static fn( int $id ) => 31 === $id ? (object) array(
					'ID'           => 31,
					'post_excerpt' => 'Magična krpa od mikrofibera u jarkoj limeta zelenoj boji, sa vezenim avokadom. Upija vodu, hvata prašinu i briše staklo bez tragova — za kuhinju, kupatilo i ogledala.',
					'post_content' => 'Naš opis',
				) : null
			);
			Functions\when( 'wp_update_post' )->alias(
				function ( array $post ) use ( &$posts ): int {
					$posts[] = $post;
					return (int) $post['ID'];
				}
			);
			Functions\when( 'get_post_meta' )->alias( fn( int $id, string $key ) => $this->meta[ $id ][ $key ] ?? '' );
			$this->meta[31] = array(
				'_yoast_wpseo_title'    => 'Magična Krpica Avokado, Limeta | Krpa za Staklo i Kuhinju',
				'_yoast_wpseo_metadesc' => 'Naš Yoast opis',
			);

			$this->assertSame( 2, ( new Cloths() )->reword() );

			$this->assertSame( array( array( 'ID' => 31, 'post_excerpt' => Cloths::ITEMS['avokado-limeta']['short'] ) ), $posts );
			$this->assertStringStartsWith( 'Magična Krpa za Stakla', $this->meta[31]['_yoast_wpseo_title'] );
			$this->assertSame( 'Naš Yoast opis', $this->meta[31]['_yoast_wpseo_metadesc'] );
			$this->assertStringContainsString( 'krpa za stakla', Cloths::ITEMS['avokado-limeta']['short'] );
		}

		/**
		 * The cloths are Kruška and Avokado: the colour names leave the copy,
		 * the photograph's alt and its title, wherever they are still the
		 * theme's (or, for the avocado cloth, the shop's earlier) text.
		 *
		 * @return void
		 */
		public function test_reword_names_the_cloths_kruska_and_avokado(): void {
			$this->options[ Cloths::MAP_OPTION ] = array( 'avokado-zalfija' => 32 );

			$posts = array();
			Functions\when( 'get_post' )->alias(
				static function ( int $id ) {
					if ( 32 === $id ) {
						return (object) array(
							'ID'           => 32,
							'post_title'   => 'Magična krpa Avokado',
							'post_excerpt' => 'Magična krpa od mikrofibera u nežnoj zelenoj boji, sa vezenim nasmejanim avokadom. Upija vodu, hvata prašinu i briše staklo bez tragova &#8212; za kuhinju, kupatilo i ogledala.',
							'post_content' => 'Naš opis',
						);
					}
					return 77 === $id ? (object) array( 'ID' => 77, 'post_title' => 'Magična krpica Avokado, žalfija' ) : null;
				}
			);
			Functions\when( 'get_post_thumbnail_id' )->justReturn( 77 );
			Functions\when( 'wp_update_post' )->alias(
				function ( array $post ) use ( &$posts ): int {
					$posts[] = $post;
					return (int) $post['ID'];
				}
			);
			Functions\when( 'get_post_meta' )->alias( fn( int $id, string $key ) => $this->meta[ $id ][ $key ] ?? '' );
			$this->meta[32] = array(
				'_yoast_wpseo_title'    => 'Magična Krpica Avokado | Krpa za Staklo i Kuhinju',
				'_yoast_wpseo_metadesc' => 'Naš Yoast opis',
			);
			$this->meta[77] = array( '_wp_attachment_image_alt' => 'Magična krpa od mikrofibera u nežnoj žalfija zelenoj boji sa vezenim nasmejanim avokadom, na pultu u kupatilu' );

			$this->assertSame( 4, ( new Cloths() )->reword() );

			$this->assertSame(
				array(
					array( 'ID' => 32, 'post_excerpt' => Cloths::ITEMS['avokado-zalfija']['short'] ),
					array( 'ID' => 77, 'post_title' => 'Magična krpa Avokado' ),
				),
				$posts,
				'the excerpt (entities decoded to compare) and the photograph\'s title; the shop\'s product name was already right'
			);
			$this->assertSame( 'Magična Krpa za Stakla Avokado | Mikrofiber bez Tragova', $this->meta[32]['_yoast_wpseo_title'] );
			$this->assertSame( 'Naš Yoast opis', $this->meta[32]['_yoast_wpseo_metadesc'] );
			$this->assertStringNotContainsStringIgnoringCase( 'žalfij', $this->meta[77]['_wp_attachment_image_alt'] );

			foreach ( Cloths::ITEMS as $key => $item ) {
				foreach ( array( 'name', 'alt', 'short', 'seo_title', 'seo_description' ) as $field ) {
					$this->assertDoesNotMatchRegularExpression( '/limet|žalfij/iu', (string) $item[ $field ], $key . ' ' . $field );
				}
			}
		}

		/**
		 * The storefront only lists cloths that exist, are published and can
		 * be bought.
		 *
		 * @return void
		 */
		public function test_products_lists_only_what_can_be_sold(): void {
			$this->options[ Cloths::MAP_OPTION ] = array(
				'avokado-limeta'  => 1,
				'avokado-zalfija' => 2,
			);

			$make = static fn( int $id, string $status ) => new class( 'Krpica', '299', true, $id, $status ) extends \WC_Product {
				private string $status;

				public function __construct( string $name, string $price, bool $purchasable, int $id, string $status ) {
					parent::__construct( $name, $price, $purchasable, $id );
					$this->status = $status;
				}

				public function get_status(): string {
					return $this->status;
				}

				public function add_to_cart_url(): string {
					return '?add-to-cart=' . $this->get_id();
				}
			};

			Functions\when( 'wc_get_product' )->alias( fn( int $id ) => 1 === $id ? $make( 1, 'publish' ) : $make( 2, 'draft' ) );
			Functions\when( 'get_permalink' )->alias( fn( int $id ) => 'https://cosypaw.test/p/' . $id );

			$rows = Cloths::products();

			$this->assertCount( 1, $rows );
			$this->assertSame( 1, $rows[0]['id'] );
			$this->assertSame( 299, $rows[0]['price'] );
			$this->assertSame( 299, Cloths::from_price( $rows ) );
		}

		/**
		 * The set is kept out of the single cloths and offered with what it
		 * saves against buying both — and only while it saves anything.
		 *
		 * @return void
		 */
		public function test_the_set_is_offered_only_while_it_saves(): void {
			$this->options[ Cloths::MAP_OPTION ] = array(
				'avokado-limeta'  => 1,
				'avokado-zalfija' => 2,
				Cloths::SET       => 3,
			);

			$set_price = '299';
			$make      = static fn( int $id, string $price ) => new class( 'Krpica', $price, true, $id ) extends \WC_Product {
				public function get_status(): string {
					return 'publish';
				}

				public function add_to_cart_url(): string {
					return '?add-to-cart=' . $this->get_id();
				}
			};

			Functions\when( 'wc_get_product' )->alias( function ( int $id ) use ( $make, &$set_price ) {
				return $make( $id, 3 === $id ? $set_price : '299' );
			} );
			Functions\when( 'get_permalink' )->alias( fn( int $id ) => 'https://cosypaw.test/p/' . $id );

			$cloths = Cloths::products();
			$this->assertSame( array( 1, 2 ), array_column( $cloths, 'id' ) );

			$set = Cloths::set( $cloths );
			$this->assertNotNull( $set );
			$this->assertSame( 3, $set['id'] );
			$this->assertSame( 299, $set['price'] );
			$this->assertSame( 598, $set['separately'] );
			$this->assertSame( 299, $set['saving'] );

			// A cloth it holds is off sale: nothing to compare it with.
			$this->assertNull( Cloths::set( array_slice( $cloths, 0, 1 ) ) );

			// Priced up to both cloths in wp-admin: no longer a deal.
			$set_price = '598';
			$this->assertNull( Cloths::set( $cloths ) );
		}

		/**
		 * With nothing on sale the price copy still has a number to quote.
		 *
		 * @return void
		 */
		public function test_from_price_falls_back_to_the_launch_price(): void {
			$this->assertSame( Cloths::PRICE, Cloths::from_price( array() ) );
		}

		/**
		 * is_cloth() knows the mapped ids and nothing else.
		 *
		 * @return void
		 */
		public function test_is_cloth_reads_the_map(): void {
			$this->options[ Cloths::MAP_OPTION ] = array( 'avokado-limeta' => 9 );

			$this->assertTrue( Cloths::is_cloth( 9 ) );
			$this->assertFalse( Cloths::is_cloth( 10 ) );
			$this->assertFalse( Cloths::is_cloth( 0 ) );
		}
	}
}
