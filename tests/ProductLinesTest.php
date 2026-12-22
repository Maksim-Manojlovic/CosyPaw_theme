<?php
/**
 * Unit tests for the Cuddle Puff pillows and the long towels — the product
 * lines built on \Theme\ProductLine after the cloths.
 *
 * @package CosyPaw\Tests
 */

declare(strict_types=1);

namespace {
	if ( ! class_exists( 'WP_Post' ) ) {
		/**
		 * Minimal WP_Post: an id is all ProductLine::ensure() reads.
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
		 * Just enough of WC_Product_Simple for ProductLine::ensure(): records
		 * what was set and hands out ids on save.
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
	use Theme\LongTowels;
	use Theme\Pillows;

	if ( ! defined( 'ABSPATH' ) ) {
		define( 'ABSPATH', __DIR__ . '/' );
	}
	if ( ! defined( 'OBJECT' ) ) {
		define( 'OBJECT', 'OBJECT' );
	}

	require_once __DIR__ . '/stubs.php';
	require_once dirname( __DIR__ ) . '/inc/Stock.php';
	require_once dirname( __DIR__ ) . '/inc/Swatches.php';
	require_once dirname( __DIR__ ) . '/inc/ProductLine.php';
	require_once dirname( __DIR__ ) . '/inc/Cloths.php';
	require_once dirname( __DIR__ ) . '/inc/Pillows.php';
	require_once dirname( __DIR__ ) . '/inc/LongTowels.php';

	final class ProductLinesTest extends TestCase {

		/** @var array<string,mixed> */
		private array $options = array();

		/** @var array<int,array<string,string>> */
		private array $meta = array();

		/** @var array<string,int> Category slug => term id handed out. */
		private array $terms = array();

		protected function setUp(): void {
			parent::setUp();
			Monkey\setUp();

			\WC_Product_Simple::$saved = array();
			$this->options             = array();
			$this->meta                = array();
			$this->terms               = array(
				Pillows::CATEGORY            => 61,
				LongTowels::CATEGORY         => 62,
				'peskiri'                    => 7, // WooCommerce::TOWEL_CATEGORY.
			);

			Functions\stubTranslationFunctions();
			Functions\stubs(
				array(
					'add_action'             => true,
					'add_filter'             => true,
					'is_wp_error'            => false,
					'current_user_can'       => true,
					'get_template_directory' => '/nonexistent-theme',
					'get_template_directory_uri' => 'https://cosypaw.test/wp-content/themes/cosypaw',
					'get_post'               => null,
					'get_post_thumbnail_id'  => 0,
					'get_page_by_path'       => null,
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
		}

		protected function tearDown(): void {
			Monkey\tearDown();
			parent::tearDown();
		}

		/**
		 * A sellable product double.
		 *
		 * @param int    $id    Product id.
		 * @param string $price Price.
		 * @return \WC_Product
		 */
		private static function product( int $id, string $price ): \WC_Product {
			return new class( 'Proizvod', $price, true, $id ) extends \WC_Product {
				public function get_status(): string {
					return 'publish';
				}

				public function add_to_cart_url(): string {
					return '?add-to-cart=' . $this->get_id();
				}
			};
		}

		/**
		 * Every colour of every shape is its own product, in the pillow
		 * category, at the launch price, with its Yoast fields.
		 *
		 * @return void
		 */
		public function test_it_creates_every_pillow_in_its_own_category(): void {
			$this->assertSame( count( Pillows::ITEMS ), ( new Pillows() )->ensure() );

			$this->assertCount( 25, \WC_Product_Simple::$saved );
			foreach ( \WC_Product_Simple::$saved as $id => $props ) {
				$this->assertSame( array( 61 ), $props['category_ids'] );
				$this->assertSame( (string) ( str_contains( (string) $props['slug'], '-premium-' ) ? Pillows::PREMIUM_PRICE : Pillows::PRICE ), $props['regular_price'] );
				$this->assertSame( 'publish', $props['status'] );
				$this->assertNotSame( '', $this->meta[ $id ]['_yoast_wpseo_title'] );
				$this->assertNotSame( '', $this->meta[ $id ]['_yoast_wpseo_metadesc'] );
			}

			$this->assertSame( array_keys( Pillows::ITEMS ), array_keys( $this->options[ Pillows::MAP_OPTION ] ) );
			$this->assertSame( 1599, Pillows::PRICE );
			$this->assertSame( 1890, Pillows::PREMIUM_PRICE );
		}

		/**
		 * The flowers have no eyes, beak or leaf, so they are not created
		 * with the description that promises them; the other shapes keep it.
		 *
		 * @return void
		 */
		public function test_flower_pillows_bring_their_own_description(): void {
			( new Pillows() )->ensure();

			$flowers = 0;
			foreach ( \WC_Product_Simple::$saved as $props ) {
				// The premium Šarenko and the Smajli have descriptions of their own, see below.
				if ( str_contains( (string) $props['slug'], '-premium-' ) || str_contains( (string) $props['slug'], '-smajli-' ) ) {
					continue;
				}

				$flower   = str_contains( (string) $props['slug'], '-cvetic-' ) || str_contains( (string) $props['slug'], '-latica-' );
				$flowers += (int) $flower;

				$this->assertSame( ! $flower, str_contains( (string) $props['description'], 'okicama' ), (string) $props['slug'] );
				$this->assertSame( $flower, str_contains( (string) $props['description'], 'latic' ), (string) $props['slug'] );
				$this->assertSame( ! $flower, str_contains( (string) $props['short_description'], 'okicama' ), (string) $props['slug'] );
			}

			$this->assertSame( 11, $flowers );
		}

		/**
		 * The Smajli are five colours of one shape at the line's price, each
		 * with the flower-with-a-face description: no beak, leaf, loop or size.
		 *
		 * @return void
		 */
		public function test_the_smajli_are_five_colours_of_one_shape(): void {
			$smajli = array_filter( Pillows::ITEMS, static fn( array $i ): bool => Pillows::SMILEY === $i['group'] );

			$this->assertCount( 5, $smajli );
			$this->assertCount( 5, array_unique( array_column( $smajli, 'color' ) ) );
			$this->assertCount( 5, array_unique( array_column( $smajli, 'swatch' ) ) );

			foreach ( $smajli as $key => $item ) {
				$this->assertArrayNotHasKey( 'price', $item, $key );
				$this->assertArrayNotHasKey( 'gallery', $item, $key );
				foreach ( array( 'kljun', 'listić', 'omčic', 'cm' ) as $promise ) {
					$this->assertStringNotContainsString( $promise, $item['description'], $key );
					$this->assertStringNotContainsString( $promise, $item['short'], $key );
				}
			}

			( new Pillows() )->ensure();
			$made = array_filter( \WC_Product_Simple::$saved, static fn( array $p ): bool => str_contains( (string) $p['slug'], '-smajli-' ) );
			$this->assertCount( 5, $made );
			foreach ( $made as $props ) {
				$this->assertSame( (string) Pillows::PRICE, $props['regular_price'] );
			}
		}

		/**
		 * The ribbed flowers are their own shape, the Latica, in five colours;
		 * the roze one was sold as a Cvetić and keeps its key, while reword()
		 * moves its name, slug and copy over. The fluffy Cvetić has six.
		 *
		 * @return void
		 */
		public function test_the_latica_is_its_own_shape_and_takes_the_ribbed_roze(): void {
			$latica = array_filter( Pillows::ITEMS, static fn( array $i ): bool => Pillows::PETAL === $i['group'] );
			$cvetic = array_filter( Pillows::ITEMS, static fn( array $i ): bool => Pillows::FLOWER === $i['group'] );

			$this->assertSame( array( 'cvetic-roze', 'latica-sivi', 'latica-zeleni', 'latica-lila', 'latica-breskva' ), array_keys( $latica ) );
			$this->assertCount( 6, $cvetic );
			$this->assertArrayNotHasKey( 'cvetic-roze', $cvetic );
			foreach ( array( $latica, $cvetic ) as $shape ) {
				$this->assertCount( count( $shape ), array_unique( array_column( $shape, 'color' ) ) );
				$this->assertCount( count( $shape ), array_unique( array_column( $shape, 'swatch' ) ) );
			}
			foreach ( $latica as $key => $item ) {
				$this->assertStringContainsString( 'Latica', $item['name'], $key );
				$this->assertStringStartsWith( 'cuddle-puff-jastuk-latica-', $item['slug'], $key );
				$this->assertStringContainsString( 'rebrast', $item['short'], $key );
			}

			$moved = ( new \ReflectionClassConstant( Pillows::class, 'REWORDED' ) )->getValue()['cvetic-roze'];
			$this->assertSame( 'cuddle-puff-jastuk-cvetic-roze', $moved['slug'] );
			$this->assertSame( 'Cuddle Puff jastuk Cvetić, roze', $moved['name'] );
		}

		/**
		 * reword() moves a page whose slug is still the old one, and leaves a
		 * slug the shop has changed alone.
		 *
		 * @return void
		 */
		public function test_reword_moves_the_roze_to_its_latica_slug(): void {
			$this->options[ Pillows::MAP_OPTION ] = array( 'cvetic-roze' => 203 );
			$saved = array();
			Functions\when( 'get_post' )->alias(
				static fn( int $id ) => 203 === $id ? (object) array(
					'ID'           => 203,
					'post_title'   => 'Cuddle Puff jastuk Cvetić, roze',
					'post_name'    => 'cuddle-puff-jastuk-cvetic-roze',
					'post_excerpt' => '',
					'post_content' => '',
				) : null
			);
			Functions\when( 'get_post_meta' )->justReturn( '' );
			Functions\when( 'wp_update_post' )->alias(
				function ( array $post ) use ( &$saved ): int {
					$saved[] = $post;
					return (int) $post['ID'];
				}
			);

			( new Pillows() )->reword();

			$this->assertSame( 'cuddle-puff-jastuk-latica-roze', $saved[0]['post_name'] );
			$this->assertSame( 'Cuddle Puff jastuk Latica, roze', $saved[0]['post_title'] );
		}

		/**
		 * The pillow page's parts: the faces with eyes, then the flowers, three
		 * shapes each (one row of three cards). Every shape is in exactly one,
		 * and the front page shows all six in the same order.
		 *
		 * @return void
		 */
		public function test_every_shape_has_its_place_on_the_page(): void {
			$shapes = array_values( array_unique( array_column( Pillows::ITEMS, 'group' ) ) );
			$placed = array_merge( ...array_values( Pillows::SECTIONS ) );

			sort( $shapes );
			sort( $placed );
			$this->assertSame( $shapes, $placed );
			foreach ( Pillows::SECTIONS as $keys ) {
				$this->assertCount( 3, $keys );
			}
			$this->assertSame( array( Pillows::ROUND, Pillows::SQUARE, Pillows::SMILEY ), array_values( Pillows::SECTIONS )[0] );
			$this->assertCount( 6, Pillows::FRONT_PAGE );
			$this->assertSame( array_merge( ...array_values( Pillows::SECTIONS ) ), Pillows::FRONT_PAGE );
			$this->assertSame( array(), array_diff( Pillows::FRONT_PAGE, $shapes ) );

			$groups = array_map( static fn( string $key ): array => array( 'key' => $key, 'variants' => array() ), array( Pillows::SQUARE, Pillows::PETAL, Pillows::ROUND, Pillows::FLOWER ) );
			$this->assertSame(
				array(
					'Jastuci sa okicama' => array( Pillows::ROUND, Pillows::SQUARE ),
					'Jastuci cvetovi'    => array( Pillows::FLOWER, Pillows::PETAL ),
				),
				array_map( static fn( array $in ): array => array_column( $in, 'key' ), Pillows::sections( $groups ) )
			);
			$this->assertSame( array( Pillows::ROUND, Pillows::SQUARE, Pillows::FLOWER, Pillows::PETAL ), array_column( Pillows::front_page( $groups ), 'key' ) );
		}

		/**
		 * The premium Šarenko is one product in a group of its own, at the
		 * premium price, with its own description (no beak, leaf or loop) and
		 * a second photograph in its gallery.
		 *
		 * @return void
		 */
		public function test_the_premium_sarenko_is_its_own_shape_at_its_own_price(): void {
			$item = Pillows::ITEMS['sarenko'];

			$this->assertSame( Pillows::RAINBOW, $item['group'] );
			$this->assertSame( 1890, $item['price'] );
			$this->assertGreaterThan( Pillows::PRICE, $item['price'] );
			$this->assertCount( 1, $item['gallery'] );
			$this->assertSame( 1, count( array_filter( Pillows::ITEMS, static fn( array $i ): bool => Pillows::RAINBOW === $i['group'] ) ) );

			foreach ( array( 'kljun', 'listić', 'omčic', 'cm' ) as $promise ) {
				$this->assertStringNotContainsString( $promise, $item['description'] );
				$this->assertStringNotContainsString( $promise, $item['short'] );
			}

			( new Pillows() )->ensure();
			$made = array_values( array_filter( \WC_Product_Simple::$saved, static fn( array $p ): bool => 'cuddle-puff-premium-jastuk-sarenko' === $p['slug'] ) );
			$this->assertCount( 1, $made );
			$this->assertSame( '1890', $made[0]['regular_price'] );
			$this->assertSame( $item['description'], $made[0]['description'] );
		}

		/**
		 * The long towels are not towels in the package sense: their own
		 * category, never the one that turns a product into a motif and counts
		 * it towards a 2+1.
		 *
		 * @return void
		 */
		public function test_long_towels_stay_out_of_the_towel_category(): void {
			$this->assertSame( 4, ( new LongTowels() )->ensure() );

			foreach ( \WC_Product_Simple::$saved as $props ) {
				$this->assertSame( array( 62 ), $props['category_ids'] );
				$this->assertNotContains( 7, $props['category_ids'] );
				$this->assertSame( '499', $props['regular_price'] );
			}
		}

		/**
		 * Each line keeps its own map and version, so bumping one never
		 * re-runs another.
		 *
		 * @return void
		 */
		public function test_each_line_runs_once_per_version_on_its_own(): void {
			( new Pillows() )->maybe_ensure();
			$this->assertCount( 25, \WC_Product_Simple::$saved );
			$this->assertArrayNotHasKey( LongTowels::MAP_OPTION, $this->options );

			\WC_Product_Simple::$saved = array();
			( new Pillows() )->maybe_ensure();
			$this->assertSame( array(), \WC_Product_Simple::$saved );

			( new LongTowels() )->maybe_ensure();
			$this->assertCount( 4, \WC_Product_Simple::$saved );
		}

		/**
		 * Every item carries what the cards and the media library need: a
		 * photograph that ships with the theme, alt text, a colour and its
		 * swatch, and Yoast fields within the lengths search results show.
		 *
		 * @return void
		 */
		public function test_every_item_is_complete(): void {
			$dirs = array(
				Pillows::class    => dirname( __DIR__ ) . '/assets/pillows/',
				LongTowels::class => dirname( __DIR__ ) . '/assets/long-towels/',
			);

			foreach ( $dirs as $line => $dir ) {
				foreach ( $line::ITEMS as $key => $item ) {
					$this->assertFileExists( $dir . $item['image'], $key );
					foreach ( array_keys( $item['gallery'] ?? array() ) as $file ) {
						$this->assertFileExists( $dir . $file, $key );
					}
					$this->assertNotSame( '', $item['alt'], $key );
					$this->assertNotSame( '', $item['color'], $key );
					$this->assertMatchesRegularExpression( '/^#[0-9a-f]{6}$/', $item['swatch'], $key );
					$this->assertLessThanOrEqual( 65, mb_strlen( $item['seo_title'] ), $key );
					$this->assertLessThanOrEqual( 160, mb_strlen( $item['seo_description'] ), $key );
				}
			}
		}

		/**
		 * Every pillow colour that has a sibling to choose between shows a head
		 * (a round crop of its photograph) in place of its dot, and the head
		 * ships with the theme. The lone Šarenko has no swatch row, so no head.
		 *
		 * @return void
		 */
		public function test_every_pillow_colour_has_its_head(): void {
			$counts = array_count_values( array_column( Pillows::ITEMS, 'group' ) );

			foreach ( Pillows::ITEMS as $key => $item ) {
				if ( ( $counts[ $item['group'] ] ?? 0 ) < 2 ) {
					continue;
				}
				$this->assertNotEmpty( $item['head'] ?? '', $key );
				$this->assertFileExists( dirname( __DIR__ ) . '/assets/pillows/glave/' . $item['head'], $key );
			}
		}

		/**
		 * The swatch cards get one group per shape, in ITEMS order, each
		 * colour carrying its name and swatch; a shape with nothing on sale
		 * gets no card.
		 *
		 * @return void
		 */
		public function test_groups_fold_the_colours_into_one_card_per_shape(): void {
			$this->options[ Pillows::MAP_OPTION ] = array(
				'kruzic-braon'  => 1,
				'kruzic-sivi'   => 2,
				'kockasti-roze' => 3,
				'cvetic-zuti'   => 4,
			);

			Functions\when( 'wc_get_product' )->alias( fn( int $id ) => self::product( $id, '1599' ) );
			Functions\when( 'get_permalink' )->alias( fn( int $id ) => 'https://cosypaw.test/p/' . $id );

			$rows   = Pillows::products();
			$groups = Pillows::groups( $rows );

			$this->assertSame( array( Pillows::ROUND, Pillows::SQUARE, Pillows::FLOWER ), array_column( $groups, 'key' ) );
			$this->assertSame( array( 1, 2 ), array_column( $groups[0]['variants'], 'id' ) );
			$this->assertSame( array( 'Braon', 'Siva' ), array_column( $groups[0]['variants'], 'color' ) );
			$this->assertSame( Pillows::ITEMS['kockasti-roze']['swatch'], $groups[1]['variants'][0]['swatch'] );
			$this->assertSame( array( 4 ), array_column( $groups[2]['variants'], 'id' ) );
			$this->assertSame( 'https://cosypaw.test/wp-content/themes/cosypaw/assets/pillows/glave/kruzic-braon.webp', $groups[0]['variants'][0]['head'], 'each colour brings its head' );
			$this->assertSame( 1599, Pillows::from_price( $rows ) );

			$this->assertSame( array( Pillows::ROUND ), array_column( Pillows::groups( array_slice( $rows, 0, 2 ) ), 'key' ) );
		}

		/**
		 * A product page gets a dot for every colour of its own shape, the
		 * current one marked — and nothing where it is the only colour on sale.
		 *
		 * @return void
		 */
		public function test_a_product_page_links_the_other_colours_of_its_shape(): void {
			$this->options[ Pillows::MAP_OPTION ] = array(
				'kruzic-braon'  => 1,
				'kruzic-sivi'   => 2,
				'kockasti-roze' => 3,
			);

			Functions\stubEscapeFunctions();
			Functions\when( 'get_permalink' )->alias( fn( int $id ) => 'https://cosypaw.test/p/' . $id );

			// The product on screen is the second round pillow.
			Functions\when( 'wc_get_product' )->alias( fn( int $id = 2 ) => self::product( $id, '1599' ) );

			ob_start();
			( new Pillows() )->swatches();
			$html = (string) ob_get_clean();

			$this->assertSame( 2, substr_count( $html, 'class="colour-swatch colour-swatch--head"' ), 'the two round colours, not the square one' );
			$this->assertStringContainsString( 'assets/pillows/glave/kruzic-sivi.webp', $html, 'a head in place of the dot' );
			$this->assertStringContainsString( 'href="https://cosypaw.test/p/1"', $html );
			$this->assertStringContainsString( 'href="https://cosypaw.test/p/2"', $html );
			$this->assertStringNotContainsString( 'p/3', $html );
			$this->assertSame( 1, substr_count( $html, 'aria-current' ) );

			// The square pillow is the only colour of its shape on sale.
			Functions\when( 'wc_get_product' )->alias( fn( int $id = 3 ) => self::product( $id, '1599' ) );

			ob_start();
			( new Pillows() )->swatches();
			$this->assertSame( '', (string) ob_get_clean() );
		}

		/**
		 * A product belongs to exactly one line: the maps are separate, so a
		 * pillow is never translated or given specs as a towel or a cloth.
		 *
		 * @return void
		 */
		public function test_ownership_reads_each_lines_own_map(): void {
			$this->options[ Pillows::MAP_OPTION ]    = array( 'kruzic-braon' => 9 );
			$this->options[ LongTowels::MAP_OPTION ] = array( 'meda-krem' => 10 );

			$this->assertTrue( Pillows::owns( 9 ) );
			$this->assertFalse( Pillows::owns( 10 ) );
			$this->assertTrue( LongTowels::owns( 10 ) );
			$this->assertFalse( Cloths::is_cloth( 9 ) );
			$this->assertFalse( Pillows::owns( 0 ) );
		}
	}
}
