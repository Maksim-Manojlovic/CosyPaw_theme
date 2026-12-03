<?php
/**
 * Unit tests for the shop page's cards: one card per design, its title and
 * its colour dots, and the intro above the loop.
 *
 * @package CosyPaw\Tests
 */

declare(strict_types=1);

namespace Theme\Tests;

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;
use Theme\ShopLoop;

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

require_once __DIR__ . '/stubs.php';
require_once dirname( __DIR__ ) . '/inc/ShopLoop.php';

final class ShopLoopTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		Functions\stubTranslationFunctions();
		Functions\stubEscapeFunctions();
	}

	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}

	/**
	 * A design's variants, as ProductLine::groups() returns them.
	 *
	 * @param array<int,array{0:int,1:bool}> $ids Product id => sold out.
	 * @return array<string,mixed>
	 */
	private function group( string $key, array $ids ): array {
		$variants = array();
		foreach ( $ids as $id => $sold_out ) {
			$variants[] = array(
				'key'      => $key . '-' . $id,
				'id'       => $id,
				'sold_out' => $sold_out,
			);
		}

		return array(
			'key'      => $key,
			'variants' => $variants,
		);
	}

	/**
	 * A design shows its first colour on sale and hides the rest; a design
	 * of one colour is left alone.
	 *
	 * @return void
	 */
	public function test_collapse_keeps_the_first_colour_on_sale(): void {
		$result = ShopLoop::collapse(
			array(
				$this->group( 'cvetic', array( 203 => true, 207 => false, 205 => false ) ),
				$this->group( 'sarenko', array( 366 => false ) ),
			)
		);

		$this->assertSame( array( 207 ), array_keys( $result['shown'] ) );
		$this->assertCount( 3, $result['shown'][207] );
		$this->assertSame( array( 203, 205 ), $result['hidden'] );
	}

	/**
	 * Every colour sold out: the card is the first, still shown.
	 *
	 * @return void
	 */
	public function test_collapse_falls_back_to_the_first_colour(): void {
		$result = ShopLoop::collapse( array( $this->group( 'meda', array( 159 => true, 161 => true ) ) ) );

		$this->assertSame( array( 159 ), array_keys( $result['shown'] ) );
		$this->assertSame( array( 161 ), $result['hidden'] );
	}

	/**
	 * The range line already names the line, so the name drops it.
	 *
	 * @return void
	 */
	public function test_short_title_drops_what_the_range_says(): void {
		$this->assertSame( 'Za vrtić', ShopLoop::short_title( 'Poklon paket Za vrtić' ) );
		$this->assertSame( 'Jastuk Cvetić', ShopLoop::short_title( 'Cuddle Puff jastuk Cvetić' ) );
		$this->assertSame( 'Dugi jastuk Dugonja', ShopLoop::short_title( 'Cuddle Puff dugi jastuk Dugonja' ) );
		$this->assertSame( 'Avokado', ShopLoop::short_title( 'Magična krpa Avokado' ) );
		$this->assertSame( 'Set od 2 magične krpice Avokado', ShopLoop::short_title( 'Set od 2 magične krpice Avokado' ) );
		$this->assertSame( 'Ananas', ShopLoop::short_title( 'Ananas' ) );
	}

	/**
	 * A design is named without its colour.
	 *
	 * @return void
	 */
	public function test_design_name_drops_the_colour(): void {
		$this->assertSame( 'Peškir Meda', ShopLoop::design_name( 'Peškir Meda, bež' ) );
		$this->assertSame( 'Cuddle Puff jastuk Cvetić', ShopLoop::design_name( 'Cuddle Puff jastuk Cvetić, roze' ) );
		$this->assertSame( 'Koala u torbi', ShopLoop::design_name( 'Koala u torbi' ) );
	}

	/**
	 * Range over the name; a grouped card is named for its design.
	 *
	 * @return void
	 */
	public function test_title_html(): void {
		$this->assertSame(
			'<span class="loop-range">Cuddle Puff jastuci</span><h2 class="woocommerce-loop-product__title">Jastuk Cvetić</h2>',
			ShopLoop::title_html( 'Cuddle Puff jastuk Cvetić, roze', 'Cuddle Puff jastuci', true )
		);

		// Not grouped, no range: the name as WooCommerce gives it.
		$this->assertSame(
			'<h2 class="woocommerce-loop-product__title">Cuddle Puff jastuk Cvetić, roze</h2>',
			ShopLoop::title_html( 'Cuddle Puff jastuk Cvetić, roze', '', false )
		);
	}

	/**
	 * A dot per colour, the one on show marked, each carrying what the card
	 * switches to.
	 *
	 * @return void
	 */
	public function test_swatches_mark_the_colour_on_show(): void {
		$dot  = static fn( int $id, string $color, bool $sold_out ): array => array(
			'id'       => $id,
			'color'    => $color,
			'swatch'   => '#ccc',
			'head'     => '',
			'name'     => 'Peškir Meda, ' . $color,
			'url'      => 'https://x.test/' . $id . '/',
			'cart'     => '/shop/?add-to-cart=' . $id,
			'image'    => 'https://x.test/' . $id . '.avif',
			'srcset'   => '',
			'alt'      => 'Meda',
			'sold_out' => $sold_out,
		);
		$html = ShopLoop::swatches_html( array( $dot( 159, 'krem', false ), $dot( 161, 'roze', true ) ), 159 );

		$this->assertStringContainsString( 'data-loop-swatches', $html );
		$this->assertSame( 2, preg_match_all( '/class="loop-swatch( is-sold-out)?"/', $html ) );
		$this->assertMatchesRegularExpression( '/href="https:\/\/x.test\/159\/"[^>]*aria-current="true"[^>]*data-id="159"/', $html );
		$this->assertStringNotContainsString( 'aria-current="true" data-id="161"', $html );
		$this->assertStringContainsString( 'loop-swatch is-sold-out', $html );
		$this->assertStringContainsString( 'data-sold-out="1"', $html );
	}

	/**
	 * One colour has nothing to choose between.
	 *
	 * @return void
	 */
	public function test_no_swatches_for_a_single_colour(): void {
		$this->assertSame( '', ShopLoop::swatches_html( array( array( 'id' => 1 ) ), 1 ) );
	}

	/**
	 * Lead, range links, and the Crni petak strip only while it runs.
	 *
	 * @return void
	 */
	public function test_intro_html(): void {
		$links = array(
			array(
				'url'   => 'https://x.test/jastuci/',
				'label' => 'Cuddle Puff jastuci',
			),
		);

		$html = ShopLoop::intro_html( $links, 'Crni petak' );
		$this->assertStringContainsString( 'shop-intro__lead', $html );
		$this->assertStringContainsString( '<a class="shop-ranges__link" href="https://x.test/jastuci/">Cuddle Puff jastuci</a>', $html );
		$this->assertStringContainsString( 'data-gift-open', $html );

		$this->assertStringNotContainsString( 'data-gift-open', ShopLoop::intro_html( $links, '' ) );
		$this->assertStringNotContainsString( 'shop-ranges', ShopLoop::intro_html( array(), '' ) );
	}

	/**
	 * WooCommerce's own default becomes best-selling; a chosen order stays.
	 *
	 * @return void
	 */
	public function test_default_orderby(): void {
		$this->assertSame( 'popularity', ShopLoop::default_orderby( 'menu_order' ) );
		$this->assertSame( 'price', ShopLoop::default_orderby( 'price' ) );
		$this->assertSame( 'date', ShopLoop::default_orderby( 'date' ) );
	}
}
