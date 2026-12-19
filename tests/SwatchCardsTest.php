<?php
/**
 * Unit tests for the swatch cards' markup (template-parts/swatch-cards.php):
 * what a sold-out card says before anything on it is picked.
 *
 * @package CosyPaw\Tests
 */

declare(strict_types=1);

namespace Theme\Tests;

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

require_once __DIR__ . '/stubs.php';
require_once dirname( __DIR__ ) . '/inc/Stock.php';
require_once dirname( __DIR__ ) . '/inc/Catalog.php';

/**
 * SwatchCardsTest.
 */
final class SwatchCardsTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();

		Functions\stubTranslationFunctions();
		Functions\stubEscapeFunctions();
		Functions\stubs(
			array(
				'sanitize_key'            => static fn( string $key ): string => strtolower( $key ),
				'checked'                 => static function ( $one, $two ): void {
					echo $one === $two ? 'checked' : '';
				},
				'wp_get_attachment_image' => '<img>',
			)
		);
	}

	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}

	/**
	 * A group of two variants, with a cover when asked for.
	 *
	 * @param string $key      Group key.
	 * @param bool[] $sold_out Per variant: whether it is sold out.
	 * @param bool   $cover    Whether the card opens on a cover.
	 * @return array<string,mixed>
	 */
	private function group( string $key, array $sold_out, bool $cover = false ): array {
		$group = array(
			'key'      => $key,
			'variants' => array(),
		);

		foreach ( $sold_out as $i => $gone ) {
			$group['variants'][] = array(
				'key'             => $key . $i,
				'id'              => $i + 1,
				'name'            => "$key $i",
				'price'           => 4490,
				'permalink'       => '/' . $key,
				'add_to_cart_url' => '?add-to-cart=' . $i,
				'image_id'        => 1,
				'sold_out'        => $gone,
				'color'           => "boja $i",
				'swatch'          => '#ffffff',
			);
		}

		if ( $cover ) {
			$group['cover'] = array(
				'name'      => $key . ' naslovna',
				'price'     => 4490,
				'permalink' => '/' . $key,
				'image_id'  => 1,
				'badge'     => 'Novo',
				'button'    => 'Izaberi drugara',
				'sold_out'  => ! in_array( false, $sold_out, true ),
			);
		}

		return $group;
	}

	/**
	 * The template's output.
	 *
	 * @param array<int,array<string,mixed>> $groups Groups.
	 * @return string
	 */
	private function render( array $groups ): string {
		$args = array(
			'groups' => $groups,
			'id'     => 'jastuk',
		);

		ob_start();
		require dirname( __DIR__ ) . '/template-parts/swatch-cards.php';

		return (string) ob_get_clean();
	}

	/**
	 * The cover's own markup.
	 *
	 * @param string $html Template output.
	 * @return string
	 */
	private function cover( string $html ): string {
		return (string) strstr( $html, '<div class="swatch-card__cover' );
	}

	/**
	 * With every friend sold out the cover says so: the badge over the
	 * photograph, "Rasprodato" where the button was, and no "Novo".
	 *
	 * @return void
	 */
	public function test_a_sold_out_cover_says_so(): void {
		$cover = $this->cover( $this->render( array( $this->group( 'dugonja', array( true, true ), true ) ) ) );

		$this->assertStringContainsString( 'swatch-card__cover is-sold-out', $cover );
		$this->assertStringContainsString( '<span class="sold-out-badge">Rasprodato</span>', $cover );
		$this->assertStringContainsString( 'aria-disabled="true">Rasprodato</span>', $cover );
		$this->assertStringNotContainsString( 'Izaberi drugara', $cover );
		$this->assertStringNotContainsString( 'Novo', $cover );
	}

	/**
	 * One friend left is enough for the cover to stay as it was.
	 *
	 * @return void
	 */
	public function test_a_cover_with_a_friend_left_still_sells(): void {
		$cover = $this->cover( $this->render( array( $this->group( 'dugonja', array( true, false ), true ) ) ) );

		$this->assertStringNotContainsString( 'Rasprodato', $cover );
		$this->assertStringContainsString( 'Izaberi drugara', $cover );
		$this->assertStringContainsString( 'Novo', $cover );
	}

	/**
	 * Like the towels: a card with nothing left to sell comes after every
	 * card that can be bought, and each half keeps its order.
	 *
	 * @return void
	 */
	public function test_sold_out_cards_come_last(): void {
		$html = $this->render(
			array(
				$this->group( 'dugonja', array( true, true ), true ),
				$this->group( 'kruzic', array( true, false ) ),
				$this->group( 'smajli', array( true, true ) ),
				$this->group( 'cvetic', array( false, false ) ),
			)
		);

		preg_match_all( '/name="jastuk-([a-z]+)"/', $html, $found );
		$this->assertSame( array( 'kruzic', 'cvetic', 'dugonja', 'smajli' ), array_values( array_unique( $found[1] ) ) );
	}
}
