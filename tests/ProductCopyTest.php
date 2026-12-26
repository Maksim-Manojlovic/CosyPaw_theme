<?php
/**
 * Unit tests for the towels' and pillows' own descriptions.
 *
 * @package CosyPaw\Tests
 */

declare(strict_types=1);

namespace Theme\Tests;

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;
use Theme\LongTowels;
use Theme\Pillows;
use Theme\ProductCopy;

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}
if ( ! defined( 'OBJECT' ) ) {
	define( 'OBJECT', 'OBJECT' );
}

require_once dirname( __DIR__ ) . '/inc/ProductLine.php';
require_once dirname( __DIR__ ) . '/inc/Pillows.php';
require_once dirname( __DIR__ ) . '/inc/LongTowels.php';
require_once dirname( __DIR__ ) . '/inc/Dugonja.php';
require_once dirname( __DIR__ ) . '/inc/Cloths.php';
require_once dirname( __DIR__ ) . '/inc/GiftBundles.php';
require_once dirname( __DIR__ ) . '/inc/ProductCopy.php';

final class ProductCopyTest extends TestCase {

	/**
	 * Posts by slug.
	 *
	 * @var array<string,object>
	 */
	private array $posts = array();

	/**
	 * What was saved, in order.
	 *
	 * @var array<int,array<string,mixed>>
	 */
	private array $saved = array();

	/**
	 * Descriptions for Google, by post id.
	 *
	 * @var array<int,string>
	 */
	private array $metas = array();

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		$this->posts = array();
		$this->saved = array();
		$this->metas = array();

		Functions\when( 'get_post_meta' )->alias( fn( int $id ) => $this->metas[ $id ] ?? '' );
		Functions\when( 'update_post_meta' )->alias(
			function ( int $id, string $key, string $value ): void {
				$this->assertSame( '_yoast_wpseo_metadesc', $key );
				$this->metas[ $id ] = $value;
			}
		);
		Functions\when( 'get_page_by_path' )->alias( fn( string $slug ) => $this->posts[ $slug ] ?? null );
		Functions\when( 'wp_update_post' )->alias(
			function ( array $post ): int {
				$this->saved[] = $post;
				foreach ( $this->posts as $existing ) {
					if ( $existing->ID === $post['ID'] ) {
						foreach ( $post as $field => $value ) {
							$existing->$field = $value;
						}
					}
				}

				return $post['ID'];
			}
		);
	}

	protected function tearDown(): void {
		unset( $_SERVER['REQUEST_METHOD'] );
		Monkey\tearDown();
		parent::tearDown();
	}

	private function post( string $slug, string $content = '', string $excerpt = '' ): void {
		$this->posts[ $slug ] = (object) array(
			'ID'           => count( $this->posts ) + 1,
			'post_content' => $content,
			'post_excerpt' => $excerpt,
		);
	}

	public function test_an_empty_or_theme_written_description_is_replaced_and_the_shops_own_stays(): void {
		$old = Pillows::descriptions();
		$this->post( 'peskiric-meda' );
		$this->post( 'peskiric-panda', 'Tekst koji je napisala prodavnica.' );
		$this->post( 'peskiric-ananas', '[video id="5"]' );
		$this->post( 'peskiric-avokado', '<img src="x.webp">' );
		$this->post( 'cuddle-puff-jastuk-kruzic-braon', $old[0] );
		$this->post( 'peskir-meda-bez', LongTowels::descriptions()[0] );

		$this->assertSame( 3, ( new ProductCopy() )->run( 100 ) );
		$this->assertSame( ProductCopy::html( ProductCopy::DESCRIPTIONS['peskiric-meda'] ), $this->posts['peskiric-meda']->post_content );
		$this->assertStringContainsString( 'boje karamele', $this->posts['cuddle-puff-jastuk-kruzic-braon']->post_content );
		$this->assertSame( 'Tekst koji je napisala prodavnica.', $this->posts['peskiric-panda']->post_content );

		// Nothing but the text is ever saved, and a second run saves nothing.
		foreach ( $this->saved as $post ) {
			$this->assertSame( array(), array_diff( array_keys( $post ), array( 'ID', 'post_content', 'post_excerpt' ) ) );
		}
		$this->assertSame( 0, ( new ProductCopy() )->run( 100 ) );
	}

	public function test_a_wrong_short_description_is_corrected_only_while_unedited(): void {
		$short = ProductCopy::SHORTS['peskiric-koalica'];
		$this->post( 'peskiric-koalica', 'Svoj opis.', str_replace( '—', '&#8211;', $short['was'] ) );
		$this->post( 'peskiric-zeka', 'Svoj opis.', 'Svoj kratak opis.' );

		$this->assertSame( 1, ( new ProductCopy() )->run( 100 ) );
		$this->assertSame( $short['now'], $this->posts['peskiric-koalica']->post_excerpt );
		$this->assertSame( 'Svoj kratak opis.', $this->posts['peskiric-zeka']->post_excerpt );
	}

	public function test_a_withdrawn_text_is_replaced_by_the_current_one(): void {
		$old = ProductCopy::WITHDRAWN['peskiric-keksic'];
		$this->post( 'peskiric-keksic', ProductCopy::html( $old['description'] ), $old['short'] );

		$this->assertSame( 1, ( new ProductCopy() )->run( 100 ) );
		$this->assertSame( ProductCopy::html( ProductCopy::DESCRIPTIONS['peskiric-keksic'] ), $this->posts['peskiric-keksic']->post_content );
		$this->assertSame( ProductCopy::SHORTS['peskiric-keksic']['now'], $this->posts['peskiric-keksic']->post_excerpt );
		$this->assertSame( 0, ( new ProductCopy() )->run( 100 ) );

		// Every withdrawn text gives way, and none of them is current.
		foreach ( ProductCopy::WITHDRAWN as $slug => $texts ) {
			$this->posts = array();
			$this->post( $slug, ProductCopy::html( $texts['description'] ) );
			$this->assertSame( 1, ( new ProductCopy() )->run( 100 ), $slug );
			$this->assertSame( ProductCopy::html( ProductCopy::DESCRIPTIONS[ $slug ] ), $this->posts[ $slug ]->post_content );
		}

		$this->posts = array();
		$this->post( 'peskiric-keksic', 'Svoj opis.', 'Svoj kratak opis.' );
		$this->assertSame( 0, ( new ProductCopy() )->run( 100 ) );
	}

	public function test_the_price_leaves_the_google_description_only_while_unedited(): void {
		foreach ( ProductCopy::METAS as $slug => $meta ) {
			$this->assertArrayHasKey( $slug, ProductCopy::DESCRIPTIONS );
			$this->assertStringContainsString( '990 RSD', $meta['was'], $slug );
			$this->assertDoesNotMatchRegularExpression( '/RSD|\d{3}/', $meta['now'], $slug );
		}

		$this->post( 'peskiric-zeka', 'Svoj opis.' );
		$this->post( 'peskiric-meda', 'Svoj opis.' );
		$this->metas = array(
			1 => str_replace( '—', '&#8212;', ProductCopy::METAS['peskiric-zeka']['was'] ),
			2 => 'Svoj opis za Google, 990 RSD.',
		);

		// Saved with nothing but its id, so Yoast reads it again.
		$this->assertSame( 1, ( new ProductCopy() )->run( 100 ) );
		$this->assertSame( array( array( 'ID' => 1 ) ), $this->saved );
		$this->assertSame( ProductCopy::METAS['peskiric-zeka']['now'], $this->metas[1] );
		$this->assertSame( 'Svoj opis za Google, 990 RSD.', $this->metas[2] );
		$this->assertSame( 0, ( new ProductCopy() )->run( 100 ) );
	}

	public function test_it_works_in_batches_and_records_the_version_at_the_end(): void {
		foreach ( array_slice( array_keys( ProductCopy::DESCRIPTIONS ), 0, ProductCopy::BATCH + 2 ) as $slug ) {
			$this->post( $slug );
		}
		$_SERVER['REQUEST_METHOD'] = 'GET';
		Functions\when( 'get_option' )->justReturn( 0 );
		Functions\when( 'wp_doing_ajax' )->justReturn( false );
		Functions\when( 'current_user_can' )->justReturn( true );
		Functions\expect( 'update_option' )->once()->with( ProductCopy::OPTION, ProductCopy::VERSION );

		$copy = new ProductCopy();
		$copy->maybe_run();
		$this->assertCount( ProductCopy::BATCH, $this->saved );
		$copy->maybe_run();
		$this->assertCount( ProductCopy::BATCH + 2, $this->saved );
	}

	public function test_it_never_runs_while_a_form_is_being_saved(): void {
		$this->post( 'peskiric-meda' );
		$_SERVER['REQUEST_METHOD'] = 'POST';
		Functions\when( 'get_option' )->justReturn( 0 );
		Functions\when( 'wp_doing_ajax' )->justReturn( false );
		Functions\when( 'current_user_can' )->justReturn( true );

		( new ProductCopy() )->maybe_run();
		$this->assertSame( array(), $this->saved );
	}

	public function test_only_product_text_is_translated_and_an_empty_one_never_is(): void {
		$copy = new ProductCopy();
		Functions\when( '__' )->alias( static fn( string $text ): string => 'EN:' . $text );

		Functions\when( 'get_post_type' )->justReturn( 'page' );
		$this->assertSame( 'Tekst', $copy->translate_content( 'Tekst' ) );

		Functions\when( 'get_post_type' )->justReturn( 'product' );
		$this->assertSame( 'EN:Tekst', $copy->translate_content( "Tekst\n" ) );
		$this->assertSame( '', $copy->translate( '' ) );
	}

	/**
	 * Every text is unique, translated twice with the same links, and links
	 * only to products that have a page.
	 *
	 * @return void
	 */
	public function test_every_text_is_translated_with_the_same_links(): void {
		$translations = require dirname( __DIR__ ) . '/tools/product-copy-translations.php';
		$slugs        = array_keys( ProductCopy::DESCRIPTIONS );
		$links        = static function ( string $text ): array {
			preg_match_all( '/\{([a-z0-9-]+)\|/', $text, $m );
			return $m[1];
		};

		$this->assertEqualsCanonicalizing( $slugs, array_keys( $translations['description'] ) );
		$this->assertEqualsCanonicalizing( array_keys( ProductCopy::SHORTS ), array_keys( $translations['short'] ) );
		$this->assertCount( count( $slugs ), array_unique( ProductCopy::DESCRIPTIONS ) );

		foreach ( ProductCopy::DESCRIPTIONS as $slug => $text ) {
			foreach ( $translations['description'][ $slug ] as $translation ) {
				$this->assertSame( $links( $text ), $links( $translation ), $slug );
			}
			$this->assertSame( array(), array_diff( $links( $text ), $slugs, array( 'magicna-krpa-avokado', 'set-2-magicne-krpice-avokado' ) ), $slug );
			$this->assertNotContains( $slug, $links( $text ) );
			$this->assertStringNotContainsString( '{', ProductCopy::html( $text ), $slug );
		}
	}
}
