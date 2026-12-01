<?php
/**
 * Templates — the page templates live in templates/, not in the theme root.
 *
 * WordPress looks for its hierarchy (front-page.php, page-{slug}.php,
 * single.php…) in the theme root only. Every "{type}_template_hierarchy"
 * filter hands over the list of names it is about to look for; this puts
 * "templates/{name}" in front of each, so a file in templates/ wins and
 * anything still in the root (index.php, or an old copy left on the server)
 * is the fallback. WooCommerce's own templates (woocommerce/) and the
 * template parts are untouched.
 *
 * Only index.php has to stay in the root: WordPress refuses a theme without
 * it. header.php, footer.php, sidebar.php, comments.php and searchform.php
 * stay too, because get_header(), get_footer(), get_sidebar(),
 * comments_template() and get_search_form() look for them there. Without
 * sidebar.php WordPress prints its own default widgets (search, pages,
 * archives, categories) wherever get_sidebar() runs — and WooCommerce runs
 * it under every product (woocommerce_sidebar).
 *
 * @package CosyPaw
 */

declare(strict_types=1);

namespace Theme;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Templates.
 */
final class Templates {

	/**
	 * Theme directory the templates live in.
	 */
	public const DIR = 'templates';

	/**
	 * Every template type WordPress filters a hierarchy for
	 * (get_query_template()).
	 *
	 * @var string[]
	 */
	public const TYPES = array(
		'index',
		'404',
		'archive',
		'author',
		'category',
		'tag',
		'taxonomy',
		'date',
		'embed',
		'home',
		'frontpage',
		'privacypolicy',
		'page',
		'paged',
		'search',
		'single',
		'singular',
		'attachment',
	);

	/**
	 * Constructor.
	 */
	public function __construct() {
		foreach ( self::TYPES as $type ) {
			add_filter( "{$type}_template_hierarchy", array( $this, 'hierarchy' ) );
		}
	}

	/**
	 * "templates/{name}" first for each name, then the names themselves.
	 *
	 * @param mixed $templates Template file names, most specific first.
	 * @return mixed
	 */
	public function hierarchy( $templates ) {
		if ( ! is_array( $templates ) ) {
			return $templates;
		}

		$ours = array();
		foreach ( $templates as $template ) {
			if ( is_string( $template ) && '' !== $template && false === strpos( $template, '/' ) ) {
				$ours[] = self::DIR . '/' . $template;
			}
		}

		return array_merge( $ours, $templates );
	}
}
