<?php
/**
 * User privacy — keeps WordPress login names out of public view.
 *
 * WordPress publishes the login name of anyone who has published something in
 * three places: the REST users list, the author archive (?author=1 redirects
 * to /author/<login>/) and the oEmbed data of every product and page.
 *
 * It touches only those. The cart, the checkout and WooCommerce's own REST
 * routes (/wc/...) do not read any of them.
 *
 * @package CosyPaw
 */

declare(strict_types=1);

namespace Theme;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * UserPrivacy.
 */
final class UserPrivacy {

	/**
	 * The REST route that lists users; the single-user routes start with it.
	 */
	private const USERS_ROUTE = '/wp/v2/users';

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_filter( 'rest_endpoints', array( $this, 'hide_users' ) );
		add_filter( 'oembed_response_data', array( $this, 'drop_embed_author' ), 20 );

		// Before redirect_canonical (10), which would turn ?author=1 into /author/<login>/.
		add_action( 'template_redirect', array( $this, 'close_author_pages' ), 1 );
	}

	/**
	 * Unregister the users routes for everyone but the shop's staff.
	 *
	 * The block editor needs them, so whoever may edit posts keeps them. A
	 * logged-in customer may not, and sees what a visitor sees.
	 *
	 * @param mixed $endpoints Registered REST routes, route => handlers.
	 * @return mixed
	 */
	public function hide_users( $endpoints ) {
		if ( ! is_array( $endpoints ) || current_user_can( 'edit_posts' ) ) {
			return $endpoints;
		}

		foreach ( array_keys( $endpoints ) as $route ) {
			if ( 0 === strpos( (string) $route, self::USERS_ROUTE ) ) {
				unset( $endpoints[ $route ] );
			}
		}

		return $endpoints;
	}

	/**
	 * Drop the author from the oEmbed data. Both fields are optional in the
	 * oEmbed spec, so embeds keep working.
	 *
	 * @param mixed $data oEmbed response data.
	 * @return mixed
	 */
	public function drop_embed_author( $data ) {
		if ( is_array( $data ) ) {
			unset( $data['author_name'], $data['author_url'] );
		}

		return $data;
	}

	/**
	 * Send author archives to the front page.
	 *
	 * @return void
	 */
	public function close_author_pages(): void {
		if ( is_author() && wp_safe_redirect( home_url( '/' ), 301 ) ) {
			exit;
		}
	}
}
