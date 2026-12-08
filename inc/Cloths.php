<?php
/**
 * Cloths — the "magične krpice", the shop's first product that is not a towel.
 *
 * Sold on their own, at their own price, outside the towel packages. They are
 * deliberately NOT filed under the towel category (WooCommerce::TOWEL_CATEGORY):
 * a product there is picked up by register_towel() and becomes a motif — in the
 * gallery, in the builder, and counted by BundlePricing towards a 2+1 package.
 * A cloth lives in its own category and none of that touches it.
 *
 * Creation, storefront rows, translation and the product page spec list are
 * \Theme\ProductLine's; the photographs ship in assets/cloths/.
 *
 * Besides the two colours there is a set of both, a product of its own at its
 * own price (SET_PRICE). It is a plain simple product rather than a cart rule:
 * it has its own page and card, and — unlike a discount booked as a fee — the
 * free-delivery threshold sees the price it is actually sold at.
 *
 * @package CosyPaw
 */

declare(strict_types=1);

namespace Theme;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Cloths.
 */
final class Cloths extends ProductLine {

	/**
	 * Bump when a product is added to ITEMS.
	 */
	public const VERSION = 5;

	/**
	 * Option recording which registry version this install has been brought up to.
	 */
	protected const OPTION = 'cosypaw_cloths_version';

	/**
	 * Option: ITEMS key => WooCommerce product id.
	 */
	public const MAP_OPTION = 'cosypaw_cloth_map';

	/**
	 * Product category the cloths are filed under.
	 */
	public const CATEGORY = 'magicne-krpe';

	/**
	 * Its name — a database value, stored in the source language like
	 * "Peškiri" and "Paketi".
	 */
	protected const CATEGORY_NAME = 'Magične krpe';

	/**
	 * Launch price (RSD). Written once, at creation; wp-admin owns it after.
	 */
	public const PRICE = 299;

	/**
	 * ITEMS key of the set of both colours.
	 */
	public const SET = 'set-avokado';

	/**
	 * Launch price of the set (RSD) — both cloths for the price of one.
	 * Written once, at creation, like PRICE.
	 */
	public const SET_PRICE = 299;

	/**
	 * Theme directory the photographs ship in.
	 */
	protected const IMAGE_DIR = 'assets/cloths/';

	/**
	 * Key => product definition. Names and copy are Serbian database values
	 * that also serve as msgids, so the storefront can translate them while
	 * they are unedited (see translate()).
	 *
	 * The set comes last: it has no photograph of its own and reuses the ones
	 * the cloths it holds (`holds`) were given, so they have to exist first.
	 *
	 * @var array<string,array{name:string,slug:string,image:string,alt:string,short:string,seo_title:string,seo_description:string,price?:int,holds?:array<int,string>}>
	 */
	public const ITEMS = array(
		'avokado-limeta'  => array(
			'name'            => 'Magična krpa Kruška',
			'slug'            => 'magicna-krpa-kruska',
			'image'           => 'krpica-avokado-limeta.webp',
			'alt'             => 'Magična krpa od mikrofibera u jarko zelenoj boji sa vezenom kruškom, na pultu u kupatilu',
			'short'           => 'Magična krpa za stakla i kuhinju, od jarko zelene mikrofibre sa vezenom kruškom. Briše prozore, ogledala i tuš kabine bez tragova i dlačica, a u kuhinji upija vodu i hvata prašinu.',
			'seo_title'       => 'Magična Krpa za Stakla Kruška | Mikrofiber bez Tragova',
			'seo_description' => 'Magična krpa za stakla Kruška, jarko zelena mikrofibra sa vezenom kruškom: prozori, ogledala i tuš kabine bez tragova i dlačica. Pere se u mašini. Pouzećem!',
		),
		'avokado-zalfija' => array(
			'name'            => 'Magična krpa Avokado',
			'slug'            => 'magicna-krpa-avokado',
			'image'           => 'krpica-avokado-zalfija.webp',
			'alt'             => 'Magična krpa od mikrofibera u nežno zelenoj boji sa vezenim nasmejanim avokadom, na pultu u kupatilu',
			'short'           => 'Magična krpa za stakla i kuhinju, od nežno zelene mikrofibre sa vezenim nasmejanim avokadom. Briše prozore, ogledala i tuš kabine bez tragova i dlačica, a u kuhinji upija vodu i hvata prašinu.',
			'seo_title'       => 'Magična Krpa za Stakla Avokado | Mikrofiber bez Tragova',
			'seo_description' => 'Magična krpa za stakla Avokado, nežno zelena mikrofibra sa vezenim avokadom: prozori, ogledala i tuš kabine bez tragova i dlačica. Pere se u mašini. Pouzećem!',
		),
		self::SET         => array(
			'name'            => 'Set od 2 magične krpice Avokado',
			'slug'            => 'set-2-magicne-krpice-avokado',
			'image'           => 'krpica-avokado-limeta.webp',
			'alt'             => 'Magična krpa od mikrofibera u jarko zelenoj boji sa vezenom kruškom, na pultu u kupatilu',
			'short'           => 'Obe magične krpe za stakla u jednom setu — Kruška i Avokado. Jednom, vlažnom, pereš prozore, ogledala i tuš kabine, a drugom, suvom, ih poliraš do sjaja bez tragova. U kuhinji upijaju vodu i hvataju prašinu.',
			'seo_title'       => 'Set 2 Magične Krpe za Stakla | Jedna za Pranje, Druga za Sjaj',
			'seo_description' => 'Set od dve magične krpe za stakla: vlažnom pereš, suvom poliraš prozore, ogledala i tuš kabine do sjaja bez tragova. Mikrofiber, pere se u mašini. Pouzećem!',
			'price'           => self::SET_PRICE,
			'holds'           => array( 'avokado-limeta', 'avokado-zalfija' ),
		),
	);

	/**
	 * Long description, shared by both colours.
	 */
	protected const DESCRIPTION = 'Magična krpa za stakla od rebraste mikrofibre upija vodu i hvata prašinu, a ne razmazuje je. Koristi je za prozore, ogledala i tuš kabine, ali i za kuhinjske radne površine i sudove. Briše bez tragova i dlačica, bez agresivnih sredstava. Dimenzije su 29 cm x 21 cm. Pere se u mašini na 40°C, bez omekšivača, da zadrži upijanje, i služi dugo, pa trošiš manje papirnih ubrusa.';

	/**
	 * The long description before it was reworded (2026-12-07, humanized).
	 */
	private const PREVIOUS_DESCRIPTION = 'Magična krpa za stakla od rebraste mikrofibre upija vodu i hvata prašinu umesto da je razmazuje, pa je jednako dobra za prozore, ogledala i tuš kabine kao i za kuhinjske radne površine i sudove. Briše bez tragova i dlačica, bez agresivnih sredstava. Dimenzije su 29 cm x 21 cm. Višekratna je i pere se u mašini na 40°C, bez omekšivača, da zadrži upijanje — i zamenjuje gomilu papirnih ubrusa.';

	/**
	 * See ProductLine::OLD_DESCRIPTIONS.
	 */
	protected const OLD_DESCRIPTIONS = array( self::PREVIOUS_DESCRIPTION );

	/**
	 * What the cloths' copy said before: first as "krpica Avokado, limeta /
	 * žalfija", then (2026-12-01 morning) leading with "magična krpa za
	 * stakla" but still naming the colours, and the avocado cloth's copy as
	 * the shop typed it. The shop calls the cloths Kruška (the bright green
	 * one, embroidered with a pear) and Avokado; the colour names go.
	 * ProductLine::reword() replaces a field only while it still holds one of
	 * these exactly. The long description is the same for all three; an
	 * earlier version had no dimensions.
	 *
	 * @var array<string,array<string,string|string[]>>
	 */
	protected const REWORDED = array(
		'avokado-limeta' => array(
			'name'            => 'Magična krpica Avokado, limeta',
			'alt'             => 'Magična krpa od mikrofibera u limeta zelenoj boji sa vezenim avokadom, na pultu u kupatilu',
			'short'           => array(
				'Magična krpa od mikrofibera u jarkoj limeta zelenoj boji, sa vezenim avokadom. Upija vodu, hvata prašinu i briše staklo bez tragova — za kuhinju, kupatilo i ogledala.',
				'Magična krpa za stakla i kuhinju, od mikrofibera u jarkoj limeta zelenoj boji, sa vezenim avokadom. Briše prozore, ogledala i tuš kabine bez tragova i dlačica, a u kuhinji upija vodu i hvata prašinu.',
			),
			'seo_title'       => array(
				'Magična Krpica Avokado, Limeta | Krpa za Staklo i Kuhinju',
				'Magična Krpa za Stakla Avokado, Limeta | Bez Tragova',
			),
			'seo_description' => array(
				'Magična krpa od mikrofibera sa vezenim avokadom: upija vodu, hvata prašinu i briše staklo bez tragova. Za kuhinju i kupatilo. Poruči odmah!',
				'Magična krpa za stakla od mikrofibera, limeta zelena sa vezenim avokadom: prozori, ogledala i tuš kabine bez tragova i dlačica. Pere se u mašini. Pouzećem!',
			),
			'description'     => array( self::OLD_DESCRIPTION, self::OLDER_DESCRIPTION ),
		),
		'avokado-zalfija' => array(
			'name'            => 'Magična krpica Avokado, žalfija',
			'alt'             => 'Magična krpa od mikrofibera u nežnoj žalfija zelenoj boji sa vezenim nasmejanim avokadom, na pultu u kupatilu',
			'short'           => array(
				'Magična krpa od mikrofibera u nežnoj žalfija zelenoj boji, sa vezenim nasmejanim avokadom. Upija vodu, hvata prašinu i briše staklo bez tragova — za kuhinju, kupatilo i ogledala.',
				'Magična krpa za stakla i kuhinju, od mikrofibera u nežnoj žalfija zelenoj boji, sa vezenim nasmejanim avokadom. Briše prozore, ogledala i tuš kabine bez tragova i dlačica, a u kuhinji upija vodu i hvata prašinu.',
				'Magična krpa od mikrofibera u nežnoj zelenoj boji, sa vezenim nasmejanim avokadom. Upija vodu, hvata prašinu i briše staklo bez tragova — za kuhinju, kupatilo i ogledala.',
			),
			'seo_title'       => array(
				'Magična Krpica Avokado, Žalfija | Krpa za Staklo i Kuhinju',
				'Magična Krpa za Stakla Avokado, Žalfija | Bez Tragova',
				'Magična Krpica Avokado | Krpa za Staklo i Kuhinju',
			),
			'seo_description' => array(
				'Magična krpa od mikrofibera u žalfija zelenoj boji: upija vodu, hvata prašinu i briše staklo bez tragova. Za kuhinju i kupatilo. Poruči odmah!',
				'Magična krpa za stakla od mikrofibera, žalfija zelena sa vezenim avokadom: prozori, ogledala i tuš kabine bez tragova i dlačica. Pere se u mašini. Pouzećem!',
				'Magična krpa od mikrofibera u zelenoj boji: upija vodu, hvata prašinu i briše staklo bez tragova. Za kuhinju i kupatilo. Poruči odmah!',
			),
			'description'     => array( self::OLD_DESCRIPTION, self::OLDER_DESCRIPTION ),
		),
		self::SET => array(
			'alt'             => 'Magična krpa od mikrofibera u limeta zelenoj boji sa vezenim avokadom, na pultu u kupatilu',
			'short'           => array(
				'Obe magične krpice Avokado u jednom setu — limeta i žalfija zelena. Upijaju vodu, hvataju prašinu i brišu staklo bez tragova: jedna za kuhinju, druga za staklo i ogledala.',
				'Obe magične krpe za stakla u jednom setu — limeta i žalfija zelena. Jednom, vlažnom, pereš prozore, ogledala i tuš kabine, a drugom, suvom, ih poliraš do sjaja bez tragova. U kuhinji upijaju vodu i hvataju prašinu.',
			),
			'description'     => array( self::OLD_DESCRIPTION, self::OLDER_DESCRIPTION ),
		),
	);

	/**
	 * The long description as first written, and before it gave the size.
	 */
	private const OLD_DESCRIPTION   = 'Rebrasta mikrofibra upija vodu i hvata prašinu umesto da je razmazuje, pa je ista krpa jednako dobra kao kuhinjska krpa za radne površine i sudove i kao krpa za staklo, ogledala i tuš kabine. Briše bez tragova i dlačica, bez agresivnih sredstava. Dimenzije su 29 cm x 21 cm. Višekratna je i pere se u mašini na 40°C, bez omekšivača, da zadrži upijanje — i zamenjuje gomilu papirnih ubrusa.';
	private const OLDER_DESCRIPTION = 'Rebrasta mikrofibra upija vodu i hvata prašinu umesto da je razmazuje, pa je ista krpa jednako dobra kao kuhinjska krpa za radne površine i sudove i kao krpa za staklo, ogledala i tuš kabine. Briše bez tragova i dlačica, bez agresivnih sredstava. Višekratna je i pere se u mašini na 40°C, bez omekšivača, da zadrži upijanje — i zamenjuje gomilu papirnih ubrusa.';

	/**
	 * The set of both colours, when it is on sale and actually saves something.
	 *
	 * `separately` is what the cloths it holds cost bought one by one, and
	 * `saving` the difference. A set that is not cheaper than its cloths —
	 * a price moved in wp-admin, or a cloth it holds no longer on sale — is
	 * not offered as a deal at all, so the card never shows a saving the cart
	 * would not give.
	 *
	 * @param array<int,array<string,mixed>> $cloths products() output.
	 * @return array{key:string,id:int,name:string,price:int,permalink:string,add_to_cart_url:string,image_id:int,gallery_ids:array<int,int>,separately:int,saving:int}|null
	 */
	public static function set( array $cloths ): ?array {
		$row = self::row( self::SET );
		if ( null === $row ) {
			return null;
		}

		$prices     = array_column( $cloths, 'price', 'key' );
		$separately = 0;
		foreach ( self::ITEMS[ self::SET ]['holds'] ?? array() as $held ) {
			if ( empty( $prices[ $held ] ) ) {
				return null;
			}
			$separately += (int) $prices[ $held ];
		}

		if ( $row['price'] < 1 || $separately <= $row['price'] ) {
			return null;
		}

		$row['separately'] = $separately;
		$row['saving']     = $separately - $row['price'];

		return $row;
	}

	/**
	 * Whether a product is one of the cloths.
	 *
	 * @param int $product_id Product id.
	 * @return bool
	 */
	public static function is_cloth( int $product_id ): bool {
		return self::owns( $product_id );
	}

	/**
	 * The spec list under a cloth's summary.
	 *
	 * @param string $key ITEMS key of the product on screen.
	 * @return array<string,string>
	 */
	protected function spec_rows( string $key ): array {
		$specs = array();

		if ( self::SET === $key ) {
			$specs[ __( 'U setu', 'cosypaw' ) ] = __( '2 krpe: Kruška i Avokado.', 'cosypaw' );
		}

		return $specs + array(
			__( 'Materijal', 'cosypaw' )  => __( 'Rebrasta mikrofibra — upija vodu i hvata prašinu.', 'cosypaw' ),
			__( 'Dimenzije', 'cosypaw' )  => __( '29 cm x 21 cm.', 'cosypaw' ),
			__( 'Namena', 'cosypaw' )     => __( 'Kuhinja, staklo, ogledala, tuš kabine i radne površine.', 'cosypaw' ),
			__( 'Održavanje', 'cosypaw' ) => __( 'Mašinsko pranje na 40°C, bez omekšivača.', 'cosypaw' ),
			__( 'Dostava', 'cosypaw' )    => __( 'Plaćanje pouzećem, isporuka 2–4 dana širom Srbije.', 'cosypaw' ),
		);
	}
}
