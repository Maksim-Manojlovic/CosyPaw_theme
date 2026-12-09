<?php
/**
 * Unit tests for the Meta pixel's autoConfig switch.
 *
 * The plugin is detected by a function that, once Brain Monkey defines it,
 * stays defined for the rest of the run: the test without the plugin comes
 * first.
 *
 * @package CosyPaw\Tests
 */

declare(strict_types=1);

namespace Theme\Tests;

use Brain\Monkey;
use Brain\Monkey\Actions;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;
use Theme\MetaPixel;

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

require_once dirname( __DIR__ ) . '/inc/MetaPixel.php';

final class MetaPixelTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		Functions\when( 'apply_filters' )->returnArg( 2 );
	}

	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}

	public function test_nothing_is_printed_without_the_plugin(): void {
		if ( function_exists( 'facebook_for_woocommerce' ) ) {
			$this->markTestSkipped( 'The plugin function was defined by an earlier test.' );
		}

		Actions\expectAdded( 'wp_head' )->once()->with( \Mockery::type( 'array' ), 1 );

		$this->assertSame( '', ( new MetaPixel() )->script() );
	}

	public function test_the_switch_is_set_for_the_pixel_before_init(): void {
		Functions\when( 'facebook_for_woocommerce' )->justReturn( null );

		$html = ( new MetaPixel() )->script();

		$this->assertStringContainsString( "fbq('set','autoConfig',false,'1445651924285954');", $html );
		// The base code steps aside when fbq exists, so the plugin's copy and
		// this one never load fbevents.js twice.
		$this->assertStringContainsString( 'if(f.fbq)return;', $html );
		$this->assertStringNotContainsString( "fbq('init'", $html );
	}

	public function test_an_id_that_is_not_digits_prints_nothing(): void {
		Functions\when( 'facebook_for_woocommerce' )->justReturn( null );
		Functions\when( 'apply_filters' )->justReturn( "1');alert(1);//" );

		$this->assertSame( '', ( new MetaPixel() )->script() );
	}
}
