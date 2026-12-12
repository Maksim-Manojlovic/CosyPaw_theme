<?php
/**
 * Unit tests for the badges above the checkout's "Naručite".
 *
 * @package CosyPaw\Tests
 */

declare(strict_types=1);

namespace Theme\Tests;

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;
use Theme\CheckoutAssurance;

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

require_once dirname( __DIR__ ) . '/inc/CheckoutAssurance.php';

final class CheckoutAssuranceTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();

		Functions\stubs(
			array(
				'__'       => static fn( $text ) => $text,
				'esc_html' => static fn( $text ) => htmlspecialchars( (string) $text, ENT_QUOTES ),
			)
		);
	}

	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}

	public function test_the_badges_sit_right_above_the_button(): void {
		$hooks = array();
		Functions\when( 'add_action' )->alias(
			static function ( $hook ) use ( &$hooks ) {
				$hooks[] = $hook;
				return true;
			}
		);

		new CheckoutAssurance();

		$this->assertSame( array( 'woocommerce_review_order_before_submit' ), $hooks );
	}

	public function test_three_badges_state_payment_delivery_and_safety(): void {
		Functions\when( 'add_action' )->justReturn( true );

		$html = ( new CheckoutAssurance() )->markup();

		$this->assertSame( 3, substr_count( $html, 'class="checkout-assurance__item"' ) );
		$this->assertStringContainsString( 'Plaćanje pouzećem', $html );
		$this->assertStringContainsString( "Isporuka 2–\u{2060}4\u{00A0}dana", $html );
		$this->assertStringContainsString( 'Bezbedna kupovina', $html );
		$this->assertStringContainsString( 'aria-hidden="true"', $html );
	}

	public function test_nothing_promises_what_the_courier_controls(): void {
		Functions\when( 'add_action' )->justReturn( true );

		$html = ( new CheckoutAssurance() )->markup();

		$this->assertStringNotContainsStringIgnoringCase( 'garant', $html );
	}
}
