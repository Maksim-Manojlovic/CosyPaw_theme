<?php
/**
 * Unit tests for the picture shown when a product is shared.
 *
 * @package CosyPaw\Tests
 */

declare(strict_types=1);

namespace Theme\Tests;

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;
use Theme\ShareImage;

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

require_once dirname( __DIR__ ) . '/inc/ShareImage.php';

final class ShareImageTest extends TestCase {

	/**
	 * Post meta: [id][key].
	 *
	 * @var array<int,array<string,mixed>>
	 */
	private array $meta = array();

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();
		$this->meta = array();

		Functions\when( 'get_post_meta' )->alias( fn( int $id, string $key ) => $this->meta[ $id ][ $key ] ?? '' );
		Functions\when( 'metadata_exists' )->alias( fn( string $type, int $id, string $key ): bool => isset( $this->meta[ $id ][ $key ] ) );
		Functions\when( 'update_post_meta' )->alias(
			function ( int $id, string $key, $value ): void {
				$this->meta[ $id ][ $key ] = $value;
			}
		);
		Functions\when( 'get_post_thumbnail_id' )->alias( static fn( int $id ): int => $id + 100 );
		Functions\when( 'get_queried_object_id' )->justReturn( 1 );
		Functions\when( 'wp_get_attachment_url' )->justReturn( 'https://shop.test/wp-content/uploads/2026/06/Keksic.avif' );
	}

	protected function tearDown(): void {
		unset( $_SERVER['REQUEST_METHOD'] );
		Monkey\tearDown();
		parent::tearDown();
	}

	private function container(): object {
		return new class() {
			/**
			 * Images added.
			 *
			 * @var array<int,mixed>
			 */
			public array $added = array();

			public function add_image( $image ): void {
				$this->added[] = $image;
			}
		};
	}

	public function test_a_product_with_a_copy_is_shared_with_it(): void {
		Functions\when( 'is_singular' )->justReturn( true );
		$this->meta[101][ ShareImage::META ] = array( 'file' => 'Keksic-share.jpg', 'width' => 900, 'height' => 1200 );

		$images = $this->container();
		$this->assertSame( $images, ( new ShareImage() )->add_to_yoast( $images ) );
		$this->assertSame(
			array(
				array(
					'url'    => 'https://shop.test/wp-content/uploads/2026/06/Keksic-share.jpg',
					'width'  => 900,
					'height' => 1200,
					'type'   => 'image/jpeg',
				),
			),
			$images->added
		);
	}

	public function test_yoast_is_left_alone_without_a_copy_or_with_an_image_picked_by_hand(): void {
		Functions\when( 'is_singular' )->justReturn( true );
		$share  = new ShareImage();
		$images = $this->container();

		$share->add_to_yoast( $images );
		$this->meta[101][ ShareImage::META ] = array();
		$share->add_to_yoast( $images );
		$this->meta[101][ ShareImage::META ]           = array( 'file' => 'x-share.jpg', 'width' => 1, 'height' => 1 );
		$this->meta[1]['_yoast_wpseo_opengraph-image'] = 'https://shop.test/own.jpg';
		$share->add_to_yoast( $images );

		$this->assertSame( array(), $images->added );
		$this->assertNull( $share->add_to_yoast( null ) );
	}

	public function test_other_pages_are_left_alone(): void {
		Functions\when( 'is_singular' )->justReturn( false );
		$this->meta[101][ ShareImage::META ] = array( 'file' => 'x-share.jpg', 'width' => 1, 'height' => 1 );

		$images = $this->container();
		( new ShareImage() )->add_to_yoast( $images );
		$this->assertSame( array(), $images->added );
	}

	public function test_only_avif_photographs_are_handled_once_each_and_in_batches(): void {
		Functions\when( 'get_posts' )->justReturn( array( 1, 2, 3, 4 ) );
		Functions\when( 'get_post_mime_type' )->alias( static fn( int $id ): string => 102 === $id ? 'image/webp' : 'image/avif' );
		// No file: still marked, so it is not tried on every page view.
		Functions\when( 'get_attached_file' )->justReturn( '' );

		$share = new ShareImage();
		$this->assertSame( 2, $share->run( 2 ) );
		$this->assertSame( 1, $share->run( 2 ) );
		$this->assertSame( 0, $share->run( 2 ) );
		$this->assertSame( array( 101, 103, 104 ), array_keys( $this->meta ) );
	}

	public function test_nothing_is_made_outside_a_staff_page_view(): void {
		Functions\when( 'get_option' )->justReturn( false );
		Functions\when( 'wp_doing_ajax' )->justReturn( false );
		Functions\when( 'current_user_can' )->justReturn( false );
		Functions\expect( 'get_posts' )->never();
		Functions\expect( 'update_option' )->never();

		$_SERVER['REQUEST_METHOD'] = 'GET';
		( new ShareImage() )->maybe_run();

		Functions\when( 'current_user_can' )->justReturn( true );
		$_SERVER['REQUEST_METHOD'] = 'POST';
		( new ShareImage() )->maybe_run();
		$this->addToAssertionCount( 1 );
	}

	public function test_a_new_photograph_starts_another_look(): void {
		Functions\expect( 'delete_option' )->once()->with( ShareImage::OPTION );

		$share = new ShareImage();
		$share->photo_changed( 1, 30, '_thumbnail_id' );
		$share->photo_changed( 1, 30, '_stock' );
		$this->addToAssertionCount( 1 );
	}
}
