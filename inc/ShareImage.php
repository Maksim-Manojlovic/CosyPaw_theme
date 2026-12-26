<?php
/**
 * Share image — the picture shown when a product's link is shared.
 *
 * Yoast offers only JPEG, PNG, GIF and WebP to Facebook, Viber and the rest,
 * so a product with an AVIF photograph was shared with the shop's logo. Such
 * a photograph gets a JPEG copy, used for sharing alone; the shop keeps
 * showing the AVIF.
 *
 * The copies are made in wp-admin, a few per page view: once for the products
 * there are, and again after any product's photograph changes. A visitor's
 * request only reads which copy exists, so neither the cart nor the checkout
 * ever waits on one.
 *
 * @package CosyPaw
 */

declare(strict_types=1);

namespace Theme;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ShareImage.
 */
final class ShareImage {

	/**
	 * Option set while every product's photograph has been looked at.
	 */
	public const OPTION = 'cosypaw_share_images_done';

	/**
	 * Attachment meta: the copy as file (name only), width and height. An
	 * empty array when the server could not make one, so it is not retried.
	 */
	public const META = '_cosypaw_share_image';

	/**
	 * Copies made in one wp-admin request.
	 */
	public const BATCH = 4;

	/**
	 * Longest side of a copy, in pixels.
	 */
	private const MAX_SIDE = 1200;

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'admin_init', array( $this, 'maybe_run' ), 30 );
		add_action( 'added_post_meta', array( $this, 'photo_changed' ), 10, 3 );
		add_action( 'updated_post_meta', array( $this, 'photo_changed' ), 10, 3 );
		add_action( 'delete_attachment', array( $this, 'delete_copy' ) );

		add_filter( 'wpseo_add_opengraph_images', array( $this, 'add_to_yoast' ) );
	}

	/**
	 * Make the next few copies, on an ordinary wp-admin page view by someone
	 * allowed to edit products.
	 *
	 * @return void
	 */
	public function maybe_run(): void {
		if ( get_option( self::OPTION )
			|| 'GET' !== ( $_SERVER['REQUEST_METHOD'] ?? '' )
			|| wp_doing_ajax()
			|| ! current_user_can( 'edit_products' ) ) {
			return;
		}

		if ( $this->run( self::BATCH ) < self::BATCH ) {
			update_option( self::OPTION, 1 );
		}
	}

	/**
	 * Make copies for products whose AVIF photograph has none yet.
	 *
	 * @param int $limit Most photographs to handle.
	 * @return int Number handled, whether or not a copy could be made.
	 */
	public function run( int $limit ): int {
		$products = get_posts(
			array(
				'post_type'      => 'product',
				'post_status'    => 'any',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
			)
		);

		$handled = 0;
		foreach ( $products as $product ) {
			if ( $handled >= $limit ) {
				break;
			}

			$image = (int) get_post_thumbnail_id( (int) $product );
			if ( $image < 1 || 'image/avif' !== get_post_mime_type( $image ) || metadata_exists( 'post', $image, self::META ) ) {
				continue;
			}

			update_post_meta( $image, self::META, $this->make_copy( $image ) );
			++$handled;
		}

		return $handled;
	}

	/**
	 * Look again after a photograph is set on anything.
	 *
	 * @param mixed  $meta_id Meta id.
	 * @param mixed  $post_id Post id.
	 * @param string $key     Meta key.
	 * @return void
	 */
	public function photo_changed( $meta_id, $post_id, $key ): void {
		if ( '_thumbnail_id' === $key ) {
			delete_option( self::OPTION );
		}
	}

	/**
	 * Offer the copy to Yoast on a product's page. A social image picked by
	 * hand in Yoast's own box is left to win.
	 *
	 * @param mixed $images Yoast's image container.
	 * @return mixed
	 */
	public function add_to_yoast( $images ) {
		if ( ! is_object( $images ) || ! method_exists( $images, 'add_image' ) || ! is_singular( 'product' ) ) {
			return $images;
		}

		$product = (int) get_queried_object_id();
		if ( '' !== (string) get_post_meta( $product, '_yoast_wpseo_opengraph-image', true ) ) {
			return $images;
		}

		$image = (int) get_post_thumbnail_id( $product );
		$copy  = $image > 0 ? get_post_meta( $image, self::META, true ) : null;
		$url   = is_array( $copy ) && ! empty( $copy['file'] ) ? (string) wp_get_attachment_url( $image ) : '';
		if ( '' === $url ) {
			return $images;
		}

		$images->add_image(
			array(
				'url'    => dirname( $url ) . '/' . $copy['file'],
				'width'  => (int) $copy['width'],
				'height' => (int) $copy['height'],
				'type'   => 'image/jpeg',
			)
		);

		return $images;
	}

	/**
	 * Delete the copy along with its photograph.
	 *
	 * @param mixed $image Attachment id.
	 * @return void
	 */
	public function delete_copy( $image ): void {
		$copy = get_post_meta( (int) $image, self::META, true );
		if ( is_array( $copy ) && ! empty( $copy['file'] ) ) {
			wp_delete_file( dirname( (string) get_attached_file( (int) $image ) ) . '/' . basename( (string) $copy['file'] ) );
		}
	}

	/**
	 * Save a JPEG of a photograph next to it.
	 *
	 * @param int $image Attachment id.
	 * @return array{file:string,width:int,height:int}|array{} Empty when it cannot be made.
	 */
	private function make_copy( int $image ): array {
		$path = (string) get_attached_file( $image );
		if ( '' === $path || ! file_exists( $path ) ) {
			return array();
		}

		$editor = wp_get_image_editor( $path );
		if ( is_wp_error( $editor ) ) {
			return array();
		}

		// Refused when the photograph is already smaller, which is fine.
		$editor->resize( self::MAX_SIDE, self::MAX_SIDE );

		$dir   = dirname( $path );
		$name  = wp_unique_filename( $dir, pathinfo( $path, PATHINFO_FILENAME ) . '-share.jpg' );
		$saved = $editor->save( $dir . '/' . $name, 'image/jpeg' );
		if ( is_wp_error( $saved ) || 'image/jpeg' !== ( $saved['mime-type'] ?? '' ) ) {
			return array();
		}

		return array(
			'file'   => (string) $saved['file'],
			'width'  => (int) $saved['width'],
			'height' => (int) $saved['height'],
		);
	}
}
