<?php
/**
 * Unit tests for keeping login names out of public view.
 *
 * @package CosyPaw\Tests
 */

declare(strict_types=1);

namespace Theme\Tests;

use Brain\Monkey;
use Brain\Monkey\Actions;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;
use Theme\UserPrivacy;

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

require_once dirname( __DIR__ ) . '/inc/UserPrivacy.php';

final class UserPrivacyTest extends TestCase {

	private const ROUTES = array(
		'/wp/v2/users'               => array( 'list' ),
		'/wp/v2/users/(?P<id>[\d]+)' => array( 'one' ),
		'/wp/v2/users/me'            => array( 'me' ),
		'/wp/v2/product'             => array( 'products' ),
		'/wc/store/v1/cart'          => array( 'cart' ),
		'/wc/store/v1/checkout'      => array( 'checkout' ),
		'/wc/v3/orders'              => array( 'orders' ),
	);

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
	}

	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}

	public function test_visitors_and_customers_lose_the_users_routes_and_nothing_else(): void {
		Functions\expect( 'current_user_can' )->once()->with( 'edit_posts' )->andReturn( false );

		$this->assertSame(
			array( '/wp/v2/product', '/wc/store/v1/cart', '/wc/store/v1/checkout', '/wc/v3/orders' ),
			array_keys( ( new UserPrivacy() )->hide_users( self::ROUTES ) )
		);
	}

	public function test_staff_keep_every_route(): void {
		Functions\when( 'current_user_can' )->justReturn( true );

		$this->assertSame( self::ROUTES, ( new UserPrivacy() )->hide_users( self::ROUTES ) );
	}

	public function test_the_embed_data_loses_only_its_author(): void {
		$data = array(
			'title'       => 'Koala u torbi',
			'author_name' => 'login',
			'author_url'  => 'https://example.test/author/login/',
			'html'        => '<blockquote></blockquote>',
		);

		$privacy = new UserPrivacy();

		$this->assertSame( array( 'title', 'html' ), array_keys( $privacy->drop_embed_author( $data ) ) );
		$this->assertFalse( $privacy->drop_embed_author( false ) );
	}

	public function test_author_pages_go_home_before_the_canonical_redirect(): void {
		Actions\expectAdded( 'template_redirect' )->once()->with( \Mockery::type( 'array' ), 1 );
		Functions\when( 'is_author' )->justReturn( true );
		Functions\when( 'home_url' )->justReturn( 'https://example.test/' );
		// False, so the method returns instead of ending the test run.
		Functions\expect( 'wp_safe_redirect' )->once()->with( 'https://example.test/', 301 )->andReturn( false );

		( new UserPrivacy() )->close_author_pages();
		$this->addToAssertionCount( 1 );
	}

	public function test_every_other_page_is_left_alone(): void {
		Functions\when( 'is_author' )->justReturn( false );
		Functions\expect( 'wp_safe_redirect' )->never();

		( new UserPrivacy() )->close_author_pages();
		$this->addToAssertionCount( 1 );
	}
}
