<?php
/**
 * NewTowels — towels the theme ships after the seeder, created on their own.
 *
 * The first towels came from ProductSeeder, which only runs when somebody
 * presses its button in Tools. Later ones were typed in wp-admin by hand.
 * These are created the way the product lines are (ProductLine): once per
 * VERSION, the first time a user who may publish products opens wp-admin
 * after the deploy, because a deploy ships the theme and never the database.
 *
 * Unlike a product line, each product here is filed under the towel category
 * (WooCommerce::TOWEL_CATEGORY) and a subcategory, on purpose: saving it runs
 * WooCommerce::register_towel(), which makes it a motif like any towel added
 * by hand. It is in the gallery, the builder and the 2+1 count from then on,
 * with its pictures cut from the media library (append_shop_motifs()).
 *
 * An item may name a seed `motif` (Catalog::seed_ids()) it is the same towel
 * as. The new product then takes that motif's key in the product map, as long
 * as the product the key points at is gone or unpublished, so the motif's
 * theme photographs, copy and places (featured, bundles) come back with it.
 *
 * A product that already exists under the item's slug and is published is
 * adopted and left alone. Price, text and stock are the shop's to change in
 * wp-admin afterwards.
 *
 * @package CosyPaw
 */

declare(strict_types=1);

namespace Theme;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * NewTowels.
 */
final class NewTowels {

	/**
	 * Bump when an item is added to ITEMS.
	 */
	public const VERSION = 2;

	/**
	 * Option recording the version this install is at.
	 */
	public const OPTION = 'cosypaw_new_towels_version';

	/**
	 * Option: ITEMS key => product id.
	 */
	public const MAP_OPTION = 'cosypaw_new_towels_map';

	/**
	 * Theme directory the photographs ship in.
	 */
	public const IMAGE_DIR = 'assets/towels/';

	/**
	 * The towels. Names and copy say only what the photographs show.
	 *
	 * Keys: name, slug, subcategory (a slug under the towel category; skipped
	 * when the shop has no such term), image, alt, short, seo_title,
	 * seo_description, and optionally motif.
	 *
	 * @var array<string,array<string,string>>
	 */
	public const ITEMS = array(
		'zeka-sa-cvetom' => array(
			'name'            => 'Zeka sa cvetom',
			'slug'            => 'zeka-sa-cvetom',
			'subcategory'     => 'zivotinjice',
			'image'           => 'peskiric-zeka-sa-cvetom.webp',
			'alt'             => 'Pufnasti peškirić u obliku bele zeke u roze haljinici, sa roze cvetom u ruci i roze trakom za kačenje',
			'short'           => 'Bela zeka u roze haljinici drži cvet i čeka pored lavaboa. Peškirić je isečen po njenom obliku, mekan i pufnast, sa roze trakom za kačenje. Deca ga rado uzmu posle pranja ruku.',
			'seo_title'       => 'Peškirić Zeka sa cvetom | Dečiji peškir za ruke sa trakom',
			'seo_description' => 'Peškirić u obliku bele zeke u roze haljinici, sa cvetom u ruci. Mekan i pufnast, sa trakom za kačenje pored lavaboa. Lep poklon za decu.',
		),
		'zuta-lala'      => array(
			'name'            => 'Žuta lala',
			'slug'            => 'zuta-lala',
			'subcategory'     => 'cvetici-i-listici',
			'image'           => 'peskiric-zuta-lala.webp',
			'alt'             => 'Okrugli pufnasti peškirić sa žutom lalom i zelenim listovima na roze podlozi, sa krem ivicom i belom trakom za kačenje',
			'short'           => 'Žuta lala sa zelenim listovima na roze podlozi, oivičena krem ivicom. Okrugao i pufnast peškirić sa belom trakom, za kupatilo ili kuhinju.',
			'seo_title'       => 'Peškirić Žuta lala | Peškir za ruke sa cvetom i trakom',
			'seo_description' => 'Okrugli peškirić sa žutom lalom na roze podlozi i krem ivicom. Mekan i pufnast, sa trakom za kačenje u kupatilu ili kuhinji.',
		),
		'pastelni-cvet'  => array(
			'name'            => 'Pastelni cvet',
			'slug'            => 'pastelni-cvet',
			'subcategory'     => 'cvetici-i-listici',
			'image'           => 'peskiric-pastelni-cvet.webp',
			'alt'             => 'Pufnasti peškirić talasastog oblika sa roze cvetom i svetloplavim listovima na žutoj podlozi, sa lila ivicom i belom trakom za kačenje',
			'short'           => 'Roze cvet sa svetloplavim listovima na žutoj podlozi, a okolo mekana lila ivica. Talasast oblik, bela traka za kačenje i malo proleća pored lavaboa.',
			'seo_title'       => 'Peškirić Pastelni cvet | Peškir za ruke za kupatilo',
			'seo_description' => 'Talasast peškirić sa roze cvetom i plavim listovima na žutoj podlozi, u lila okviru. Pufnast, sa trakom za kačenje. Pastelni detalj za kupatilo.',
		),
		'tresnja'        => array(
			'name'            => 'Trešnja',
			'slug'            => 'tresnja',
			'subcategory'     => 'zalogajcici',
			'image'           => 'peskiric-tresnja.webp',
			'alt'             => 'Ovalni krem peškirić sa dve crvene trešnje, roze mašnom, natpisom Sweet Cherry i braon okvirom',
			'short'           => 'Dve crvene trešnje sa roze mašnom i vezenim natpisom SWEET CHERRY, u braon okviru. Ovalan, pufnast peškirić sa krem trakom za kačenje.',
			'seo_title'       => 'Peškirić Trešnja | Sweet Cherry peškir za ruke sa trakom',
			'seo_description' => 'Ovalni peškirić sa dve trešnje, roze mašnom i natpisom Sweet Cherry u braon okviru. Mekan i pufnast, sa trakom za kačenje pored lavaboa.',
			'motif'           => 'tresnja',
		),
		// Version 2.
		'biskvit'          => array(
			'name'            => 'Biskvit',
			'slug'            => 'biskvit',
			'subcategory'     => 'zalogajcici',
			'image'           => 'peskiric-biskvit.webp',
			'alt'             => 'Četvrtasti pufnasti peškirić u obliku biskvita sa talasastim ivicama, rupicama i nasmejanim licem, u krem okviru, sa trakom za kačenje',
			'short'           => 'Biskvit sa talasastim ivicama, rupicama i malim osmehom, na krem podlozi. Četvrtast i pufnast peškirić sa trakom za kačenje, za kupatilo ili kuhinju.',
			'seo_title'       => 'Peškirić Biskvit | Peškir za ruke u obliku keksa sa trakom',
			'seo_description' => 'Četvrtasti peškirić u obliku biskvita sa nasmejanim licem i krem ivicom. Mekan i pufnast, sa trakom za kačenje u kupatilu ili kuhinji.',
			'motif'           => 'biskvit',
		),
		'sir'              => array(
			'name'            => 'Sir',
			'slug'            => 'sir',
			'subcategory'     => 'zalogajcici',
			'image'           => 'peskiric-sir.webp',
			'alt'             => 'Pufnasti peškirić u obliku žutog trougla sira sa rupama, krupnim očima, osmehom i belim nožicama, sa trakom za kačenje',
			'short'           => 'Veselo parče sira sa rupama, krupnim očima i belim nožicama koje vire ispod. Pufnast peškirić sa belom ivicom i trakom za kačenje. Deca ga odmah primete.',
			'seo_title'       => 'Peškirić Sir | Dečiji peškir za ruke sa nožicama i trakom',
			'seo_description' => 'Peškirić u obliku žutog parčeta sira sa rupama, krupnim očima i belim nožicama. Mekan i pufnast, sa trakom za kačenje pored lavaboa.',
			'motif'           => 'sir',
		),
		'zeka-u-haljinici' => array(
			'name'            => 'Zeka u haljinici',
			'slug'            => 'zeka-u-haljinici',
			'subcategory'     => 'zivotinjice',
			'image'           => 'peskiric-zeka-u-haljinici.webp',
			'alt'             => 'Pufnasti peškirić u obliku bele zeke u roze haljinici, sa crnim konturama i belom trakom za kačenje',
			'short'           => 'Bela zeka u roze haljinici, raširenih ruku, isečena po svom obliku. Mekan i pufnast peškirić sa belom trakom za kačenje. Par sa Zekom sa cvetom.',
			'seo_title'       => 'Peškirić Zeka u haljinici | Dečiji peškir za ruke sa trakom',
			'seo_description' => 'Peškirić u obliku bele zeke u roze haljinici. Mekan i pufnast, sa trakom za kačenje pored lavaboa. Lep poklon za decu, u paru sa Zekom sa cvetom.',
		),
	);

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'admin_init', array( $this, 'maybe_ensure' ) );
	}

	/**
	 * Run ensure() unless this install is already at the current version.
	 *
	 * @return void
	 */
	public function maybe_ensure(): void {
		if ( (int) get_option( self::OPTION, 0 ) >= self::VERSION
			|| ! class_exists( '\WC_Product_Simple' )
			|| ! current_user_can( 'publish_products' ) ) {
			return;
		}

		$this->ensure();
		update_option( self::OPTION, self::VERSION );
	}

	/**
	 * Create every towel that is not in the shop yet.
	 *
	 * @return int Number of products created.
	 */
	public function ensure(): int {
		$towels = $this->term_id( WooCommerce::TOWEL_CATEGORY );
		if ( $towels < 1 ) {
			return 0;
		}

		$map     = (array) get_option( self::MAP_OPTION, array() );
		$created = 0;

		foreach ( self::ITEMS as $key => $item ) {
			$existing = (int) ( $map[ $key ] ?? 0 );
			if ( $existing > 0 && get_post( $existing ) ) {
				continue;
			}

			// Typed in by hand under the same slug and already on sale: adopt it.
			$found = get_page_by_path( $item['slug'], OBJECT, 'product' );
			if ( $found instanceof \WP_Post && 'publish' === get_post_status( (int) $found->ID ) ) {
				$map[ $key ] = (int) $found->ID;
				continue;
			}

			$categories = array( $towels );
			$sub        = $this->term_id( $item['subcategory'] );
			if ( $sub > 0 ) {
				$categories[] = $sub;
			}

			$product = new \WC_Product_Simple();
			$product->set_name( $item['name'] );
			$product->set_slug( $item['slug'] );
			$product->set_status( 'publish' );
			$product->set_catalog_visibility( 'visible' );
			$product->set_regular_price( (string) Catalog::UNIT_PRICE );
			$product->set_short_description( $item['short'] );
			$product->set_category_ids( $categories );
			$id = (int) $product->save();

			if ( $id < 1 ) {
				continue;
			}

			$image = $this->import_image( $item['image'], $id, $item['name'], $item['alt'] );
			if ( $image > 0 ) {
				$product->set_image_id( $image );
				$product->save();
			}

			update_post_meta( $id, '_yoast_wpseo_title', $item['seo_title'] );
			update_post_meta( $id, '_yoast_wpseo_metadesc', $item['seo_description'] );

			if ( isset( $item['motif'] ) ) {
				$this->take_motif( $item['motif'], $id );
			}

			$map[ $key ] = $id;
			++$created;
		}

		update_option( self::MAP_OPTION, $map );

		return $created;
	}

	/**
	 * Point a seed motif's key at a new product, if nothing on sale holds it.
	 *
	 * register_towel() has already mapped the product under a key of its own
	 * (`tresnja-<id>`, because the seed key is taken); that entry goes, so the
	 * towel is listed once.
	 *
	 * @param string $motif      Seed motif id.
	 * @param int    $product_id New product.
	 * @return bool Whether the key was taken.
	 */
	private function take_motif( string $motif, int $product_id ): bool {
		$map     = (array) get_option( WooCommerce::PRODUCT_MAP_OPTION, array() );
		$current = (int) ( $map[ $motif ] ?? 0 );

		if ( $current > 0 && $current !== $product_id && 'publish' === get_post_status( $current ) ) {
			return false;
		}

		foreach ( $map as $key => $id ) {
			if ( (int) $id === $product_id ) {
				unset( $map[ $key ] );
			}
		}
		$map[ $motif ] = $product_id;
		update_option( WooCommerce::PRODUCT_MAP_OPTION, $map );

		return true;
	}

	/**
	 * Term id of a product category, or 0. Nothing is created here: the towel
	 * tree is ProductCategories' to make.
	 *
	 * @param string $slug Category slug.
	 * @return int
	 */
	private function term_id( string $slug ): int {
		$term = get_term_by( 'slug', $slug, 'product_cat' );

		return $term ? (int) $term->term_id : 0;
	}

	/**
	 * Copy a photograph from the theme into the media library.
	 *
	 * @param string $file      File name under IMAGE_DIR.
	 * @param int    $parent_id Product it belongs to.
	 * @param string $title     Attachment title.
	 * @param string $alt       Alt text.
	 * @return int Attachment id, or 0.
	 */
	private function import_image( string $file, int $parent_id, string $title, string $alt ): int {
		$path = get_template_directory() . '/' . self::IMAGE_DIR . $file;
		if ( ! is_readable( $path ) ) {
			return 0;
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		// media_handle_sideload() moves the file it is given, so it gets a copy.
		$tmp = wp_tempnam( $file );
		if ( ! $tmp || ! copy( $path, $tmp ) ) {
			return 0;
		}

		$id = media_handle_sideload(
			array(
				'name'     => $file,
				'tmp_name' => $tmp,
			),
			$parent_id,
			$title
		);

		if ( is_wp_error( $id ) ) {
			if ( file_exists( $tmp ) ) {
				wp_delete_file( $tmp );
			}
			return 0;
		}

		update_post_meta( (int) $id, '_wp_attachment_image_alt', $alt );

		return (int) $id;
	}
}
