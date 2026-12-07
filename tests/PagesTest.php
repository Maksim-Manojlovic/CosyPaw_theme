<?php
/**
 * Unit tests for the landing-page registry.
 *
 * @package CosyPaw\Tests
 */

declare(strict_types=1);

namespace Theme\Tests;

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;
use Theme\Pages;

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

require_once __DIR__ . '/stubs.php';

require_once dirname( __DIR__ ) . '/inc/Pages.php';

final class PagesTest extends TestCase {

	/**
	 * Pages the fake database holds, slug => (object) post.
	 *
	 * @var array<string,object>
	 */
	private array $pages = array();

	/**
	 * Post meta written, id => key => value.
	 *
	 * @var array<int,array<string,string>>
	 */
	private array $meta = array();

	/**
	 * Options, name => value.
	 *
	 * @var array<string,mixed>
	 */
	private array $options = array();

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();

		$this->pages   = array();
		$this->meta    = array();
		$this->options = array();

		Functions\stubs(
			array(
				'add_action'       => true,
				'current_user_can' => true,
				'is_wp_error'      => false,
			)
		);

		Functions\when( 'get_page_by_path' )->alias( fn( string $slug ) => $this->pages[ $slug ] ?? null );
		Functions\when( 'wp_insert_post' )->alias(
			function ( array $post ): int {
				$id = 100 + count( $this->pages );

				$this->pages[ $post['post_name'] ] = (object) array_merge( $post, array( 'ID' => $id ) );

				return $id;
			}
		);
		Functions\when( 'update_post_meta' )->alias(
			function ( int $id, string $key, string $value ): bool {
				$this->meta[ $id ][ $key ] = $value;

				return true;
			}
		);
		Functions\when( 'get_post_meta' )->alias( fn( int $id, string $key ) => $this->meta[ $id ][ $key ] ?? '' );
		Functions\when( 'wp_update_post' )->alias(
			function ( array $post ): int {
				foreach ( $this->pages as $slug => $page ) {
					if ( $page->ID === $post['ID'] ) {
						$this->pages[ $slug ] = (object) array_merge( (array) $page, $post );
					}
				}

				return $post['ID'];
			}
		);
		Functions\when( 'get_option' )->alias( fn( string $name, $fallback = false ) => $this->options[ $name ] ?? $fallback );
		Functions\when( 'update_option' )->alias(
			function ( string $name, $value ): bool {
				$this->options[ $name ] = $value;

				return true;
			}
		);
	}

	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}

	/**
	 * A missing page is created, published, empty, with the plan's Yoast
	 * title and description.
	 *
	 * @return void
	 */
	public function test_it_creates_the_collection_page_with_its_seo_fields(): void {
		$this->assertSame( count( Pages::REGISTRY ), ( new Pages() )->ensure() );

		$page = $this->pages['deciji-peskiri-sa-motivima-zivotinja'];
		$this->assertSame( 'page', $page->post_type );
		$this->assertSame( 'publish', $page->post_status );
		$this->assertSame( '', $page->post_content );

		$def = Pages::REGISTRY['motivi'];
		$this->assertSame( $def['seo_title'], $this->meta[ $page->ID ]['_yoast_wpseo_title'] );
		$this->assertSame( $def['seo_description'], $this->meta[ $page->ID ]['_yoast_wpseo_metadesc'] );
		$this->assertSame( $def['seo_description'], $page->post_excerpt );
	}

	/**
	 * An existing page — possibly edited in wp-admin — is left alone.
	 *
	 * @return void
	 */
	public function test_it_leaves_an_existing_page_alone(): void {
		$this->pages['deciji-peskiri-sa-motivima-zivotinja'] = (object) array( 'ID' => 7, 'post_title' => 'Naš naslov' );

		$this->assertSame( count( Pages::REGISTRY ) - 1, ( new Pages() )->ensure() );
		$this->assertSame( 'Naš naslov', $this->pages['deciji-peskiri-sa-motivima-zivotinja']->post_title );
		$this->assertArrayNotHasKey( 7, $this->meta );
	}

	/**
	 * Once an install is at the current version, a page deleted afterwards
	 * stays deleted — the shop's call, not the theme's.
	 *
	 * @return void
	 */
	public function test_it_runs_once_per_registry_version(): void {
		$pages = new Pages();

		$pages->maybe_ensure();
		$this->assertSame( Pages::VERSION, $this->options['cosypaw_pages_version'] );

		$this->pages = array();
		$pages->maybe_ensure();

		$this->assertSame( array(), $this->pages );
	}

	/**
	 * Someone without the right to publish pages does not create them, and
	 * does not mark the install done either.
	 *
	 * @return void
	 */
	public function test_it_waits_for_a_user_who_can_publish_pages(): void {
		Functions\when( 'current_user_can' )->justReturn( false );

		( new Pages() )->maybe_ensure();

		$this->assertSame( array(), $this->pages );
		$this->assertArrayNotHasKey( 'cosypaw_pages_version', $this->options );
	}

	/**
	 * No URL for a page that does not exist or is not published, so callers
	 * fall back rather than link to a 404.
	 *
	 * @return void
	 */
	public function test_url_is_empty_until_the_page_is_published(): void {
		$this->assertSame( '', Pages::url( 'motivi' ) );
		$this->assertSame( '', Pages::url( 'nepostojeca' ) );
	}

	/**
	 * Links to the builder go to its own page once it is published, carrying
	 * a preselected motif; until then, to the front page's builder.
	 *
	 * @return void
	 */
	public function test_builder_url_prefers_the_page_and_falls_back_to_the_anchor(): void {
		Functions\when( 'home_url' )->justReturn( 'https://example.test/' );
		Functions\when( 'add_query_arg' )->alias( fn( array $args, string $url ) => $url . '?' . http_build_query( $args ) );

		$this->assertSame( 'https://example.test/#napravi-paket', Pages::builder_url() );
		$this->assertSame( 'https://example.test/?motif=zeka#napravi-paket', Pages::builder_url( array( 'motif' => 'zeka' ) ) );

		$this->pages['napravi-paket'] = new \WP_Post( 9 );
		Functions\when( 'get_permalink' )->justReturn( 'https://example.test/napravi-paket/' );

		$this->assertSame( 'https://example.test/napravi-paket/', Pages::builder_url() );
		$this->assertSame( 'https://example.test/napravi-paket/?motif=zeka', Pages::builder_url( array( 'motif' => 'zeka' ) ) );
	}

	/**
	 * The collection page that was created as "motivi" is reworded to
	 * "oblici" — but only the fields still exactly as the theme wrote them.
	 *
	 * @return void
	 */
	public function test_reword_replaces_only_untouched_fields(): void {
		$slug = Pages::REGISTRY['motivi']['slug'];

		$this->pages[ $slug ] = (object) array(
			'ID'           => 7,
			'post_title'   => 'Dečiji peškiri sa motivima životinja',
			'post_excerpt' => 'Naš opis',
		);
		$this->meta[7] = array(
			'_yoast_wpseo_title'    => 'Dečiji Peškiri sa Motivima Životinja | Najlepši Peškiri za Decu',
			'_yoast_wpseo_metadesc' => 'Naš Yoast opis',
		);

		$this->assertSame( 2, ( new Pages() )->reword() );

		$this->assertSame( Pages::REGISTRY['motivi']['title'], $this->pages[ $slug ]->post_title );
		$this->assertSame( 'Naš opis', $this->pages[ $slug ]->post_excerpt );
		$this->assertSame( Pages::REGISTRY['motivi']['seo_title'], $this->meta[7]['_yoast_wpseo_title'] );
		$this->assertSame( 'Naš Yoast opis', $this->meta[7]['_yoast_wpseo_metadesc'] );
		$this->assertStringContainsString( 'oblik', Pages::REGISTRY['motivi']['title'] );

		// Already reworded: nothing left to do.
		$this->assertSame( 0, ( new Pages() )->reword() );
	}

	/**
	 * The long towels' page was created as "Dugi peškiri"; it is "Peškiri"
	 * now, at the address it always had.
	 *
	 * @return void
	 */
	public function test_reword_drops_dugi_from_the_long_towel_page(): void {
		$slug = Pages::REGISTRY['dugi']['slug'];

		$this->pages[ $slug ] = (object) array(
			'ID'           => 9,
			'post_title'   => 'Dugi peškiri',
			'post_excerpt' => 'Naš opis',
		);
		$this->meta[9] = array(
			'_yoast_wpseo_title' => 'Dugi Peškiri sa Vezenim Medom | Mekani Peškiri za Kupatilo',
		);

		$this->assertSame( 2, ( new Pages() )->reword() );

		$this->assertSame( 'dugi-peskiri', $slug );
		$this->assertSame( 'Peškiri', $this->pages[ $slug ]->post_title );
		$this->assertSame( 'Naš opis', $this->pages[ $slug ]->post_excerpt );
		$this->assertSame( 'Peškiri sa Vezenim Medom | Mekani Peškiri za Kupatilo', $this->meta[9]['_yoast_wpseo_title'] );
	}

	/**
	 * The cloths' page leads with "magične krpe za stakla" once its Yoast
	 * fields are still the theme's originals; within snippet lengths.
	 *
	 * @return void
	 */
	public function test_reword_leads_the_cloth_page_with_glass(): void {
		$slug = Pages::REGISTRY['krpe']['slug'];

		$this->pages[ $slug ] = (object) array(
			'ID'           => 11,
			'post_title'   => 'Magične krpe',
			'post_excerpt' => 'Naš opis',
		);
		$this->meta[11] = array(
			'_yoast_wpseo_title'    => 'Magična Krpa od Mikrofibera | Najbolja Krpa za Staklo i Kuhinju',
			'_yoast_wpseo_metadesc' => 'Magična krpa od mikrofibera za čišćenje bez tragova — kuhinjska krpa i krpa za staklo u jednom. Višekratna, pere se u mašini. Poruči odmah!',
		);

		( new Pages() )->reword();

		$this->assertStringStartsWith( 'Magične Krpe za Stakla', $this->meta[11]['_yoast_wpseo_title'] );
		$this->assertStringStartsWith( 'Magične krpe za stakla', $this->meta[11]['_yoast_wpseo_metadesc'] );
		$this->assertSame( 'Magične krpe', $this->pages[ $slug ]->post_title );
		$this->assertSame( 'Naš opis', $this->pages[ $slug ]->post_excerpt );
		$this->assertLessThanOrEqual( 65, mb_strlen( Pages::REGISTRY['krpe']['seo_title'] ) );
		$this->assertLessThanOrEqual( 160, mb_strlen( Pages::REGISTRY['krpe']['seo_description'] ) );
	}

	/**
	 * The front page's description, as Google showed it, is replaced — once,
	 * and only while it is still exactly that text.
	 *
	 * @return void
	 */
	public function test_the_front_page_description_is_replaced_only_while_untouched(): void {
		$this->options['page_on_front'] = 5;
		$this->meta[5]                  = array(
			'_yoast_wpseo_metadesc' => 'Tražite najbolje dečije peškire? Naš ručno rađeni peskir od mikrofibera je mekan, upijajući i bezbedan. Srbija ih prepoznaje po kvalitetu. Naručite odmah!',
		);

		$this->assertSame( 1, ( new Pages() )->reword_front_page() );
		$this->assertSame( Pages::FRONT_DESCRIPTION, $this->meta[5]['_yoast_wpseo_metadesc'] );
		$this->assertLessThanOrEqual( 160, mb_strlen( Pages::FRONT_DESCRIPTION ) );

		// Already replaced: nothing left to do.
		$this->assertSame( 0, ( new Pages() )->reword_front_page() );

		// A description the shop wrote itself is never touched.
		$this->meta[5]['_yoast_wpseo_metadesc'] = 'Naš opis početne';
		$this->assertSame( 0, ( new Pages() )->reword_front_page() );
		$this->assertSame( 'Naš opis početne', $this->meta[5]['_yoast_wpseo_metadesc'] );
	}

	/**
	 * The live shop shows the latest posts as its front page, so Yoast keeps
	 * the description in its settings, not on a page.
	 *
	 * @return void
	 */
	public function test_with_latest_posts_as_the_front_page_the_yoast_setting_is_replaced(): void {
		$this->options['wpseo_titles'] = array(
			'title-home-wpseo'    => 'Naslov',
			'metadesc-home-wpseo' => 'Tražite najbolje dečije peškire? Naš ručno rađeni peskir od mikrofibera je mekan, upijajući i bezbedan. Srbija ih prepoznaje po kvalitetu. Naručite odmah!',
		);

		$this->assertSame( 1, ( new Pages() )->reword_front_page() );
		$this->assertSame( Pages::FRONT_DESCRIPTION, $this->options['wpseo_titles']['metadesc-home-wpseo'] );
		$this->assertSame( 'Naslov', $this->options['wpseo_titles']['title-home-wpseo'] );

		$this->assertSame( 0, ( new Pages() )->reword_front_page() );

		$this->options['wpseo_titles']['metadesc-home-wpseo'] = 'Naš opis početne';
		$this->assertSame( 0, ( new Pages() )->reword_front_page() );
		$this->assertSame( 'Naš opis početne', $this->options['wpseo_titles']['metadesc-home-wpseo'] );
	}

	/**
	 * Without Yoast there is nothing to reword.
	 *
	 * @return void
	 */
	public function test_without_yoast_there_is_nothing_to_reword(): void {
		$this->assertSame( 0, ( new Pages() )->reword_front_page() );
	}
}
