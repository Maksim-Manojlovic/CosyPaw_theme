<?php
/**
 * Unit tests for Templates: the page templates from templates/.
 *
 * @package CosyPaw\Tests
 */

declare(strict_types=1);

namespace Theme\Tests;

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;
use Theme\Templates;

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

require_once dirname( __DIR__ ) . '/inc/Templates.php';

final class TemplatesTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		Functions\when( 'add_filter' )->justReturn( true );
	}

	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}

	/**
	 * Each name is looked for in templates/ first, then where it was; a name
	 * that already carries a directory is left alone.
	 *
	 * @return void
	 */
	public function test_templates_are_looked_for_in_their_directory_first(): void {
		$this->assertSame(
			array( 'templates/page-poklon-paketi.php', 'templates/page-12.php', 'templates/page.php', 'page-poklon-paketi.php', 'page-12.php', 'page.php' ),
			( new Templates() )->hierarchy( array( 'page-poklon-paketi.php', 'page-12.php', 'page.php' ) )
		);

		$this->assertSame(
			array( 'templates/page.php', 'woocommerce/x.php', 'page.php' ),
			( new Templates() )->hierarchy( array( 'woocommerce/x.php', 'page.php' ) )
		);
	}

	/**
	 * Every template in templates/ is one WordPress would ask for by name, and
	 * the root keeps only what WordPress needs there.
	 *
	 * @return void
	 */
	public function test_the_root_keeps_only_what_wordpress_needs(): void {
		$root = dirname( __DIR__ );

		// sidebar.php: without it WordPress prints its default widgets under every
		// product (WooCommerce calls get_sidebar()). comments.php: single.php
		// calls comments_template().
		foreach ( array( 'index.php', 'header.php', 'footer.php', 'sidebar.php', 'comments.php', 'searchform.php', 'functions.php', 'style.css' ) as $file ) {
			$this->assertFileExists( $root . '/' . $file );
		}

		foreach ( glob( $root . '/templates/*.php' ) as $file ) {
			$this->assertMatchesRegularExpression( '/^(front-page|page|page-[a-z0-9-]+|404|home|archive|search|single)\.php$/', basename( $file ) );
			$this->assertFileDoesNotExist( $root . '/' . basename( $file ), 'a root copy would be the fallback, not the template' );
		}

		$this->assertFileExists( $root . '/templates/front-page.php' );
	}
}
