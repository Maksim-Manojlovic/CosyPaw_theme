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

	public function test_the_badges_sit_in_the_title_row(): void {
		$hooks = array();
		Functions\when( 'add_action' )->alias(
			static function ( $hook ) use ( &$hooks ) {
				$hooks[] = $hook;
				return true;
			}
		);

		new CheckoutAssurance();

		$this->assertSame( array( 'cosypaw_page_hero_after_title' ), $hooks );
	}

	public function test_three_badges_state_payment_delivery_and_safety(): void {
		Functions\when( 'add_action' )->justReturn( true );

		$html = ( new CheckoutAssurance() )->markup();

		$this->assertSame( 3, substr_count( $html, 'class="checkout-assurance__item"' ) );
		$this->assertStringContainsString( 'Plaćanje pouzećem', $html );
		$this->assertStringContainsString( '<span class="screen-reader-text">Isporuka: </span>2–4 dana', $html );
		$this->assertStringContainsString( 'Bezbedno', $html );
		$this->assertStringContainsString( 'aria-hidden="true"', $html );
	}

	public function test_nothing_promises_what_the_courier_controls(): void {
		Functions\when( 'add_action' )->justReturn( true );

		$html = ( new CheckoutAssurance() )->markup();

		$this->assertStringNotContainsStringIgnoringCase( 'garant', $html );
	}

	public function test_they_show_on_the_checkout_form_only(): void {
		Functions\when( 'add_action' )->justReturn( true );
		$badges = new CheckoutAssurance();

		Functions\when( 'is_checkout' )->justReturn( false );
		Functions\when( 'is_order_received_page' )->justReturn( false );
		ob_start();
		$badges->render();
		$this->assertSame( '', ob_get_clean(), 'Not on the cart or any other page.' );

		Functions\when( 'is_checkout' )->justReturn( true );
		Functions\when( 'is_order_received_page' )->justReturn( true );
		ob_start();
		$badges->render();
		$this->assertSame( '', ob_get_clean(), 'Not on the thank-you page.' );

		Functions\when( 'is_order_received_page' )->justReturn( false );
		ob_start();
		$badges->render();
		$this->assertStringContainsString( 'checkout-assurance', (string) ob_get_clean() );
	}
}
