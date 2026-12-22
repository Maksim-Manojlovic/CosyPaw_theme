<?php
/**
 * Pillows — the Cuddle Puff jastuci.
 *
 * Plush pillows in six shapes. The round, wavy-edged "Kružić" (five colours)
 * and the square "Kockasti" (three) have embroidered eyes, a little yellow
 * beak and a felt leaf. The flowers have no such face: the "Cvetić" (six) is
 * fluffy plush petals around a centre in another colour, the "Latica" (five)
 * ribbed plush, five heart-shaped petals around a cream centre, and the
 * "Smajli" (five) a flower whose centre is an embroidered smile; each carries
 * its own description and spec rows. The premium "Šarenko" (one product, at
 * PREMIUM_PRICE) is a flower of five colourful petals around an embroidered
 * face. SECTIONS sorts the shapes into the pillow page's parts. Each colour is a simple product of its own, so it has its own
 * page, photograph, alt text and Yoast fields; the storefront folds the
 * colours of one shape back into a single card with colour swatches
 * (ProductLine::groups()).
 *
 * Sold on their own at their own price, outside the towel packages, in their
 * own category. Creation, storefront rows, translation and the spec list are
 * \Theme\ProductLine's; the photographs ship in assets/pillows/. Each shape's
 * group photograph is the second picture in the gallery of every colour of
 * that shape, imported once.
 *
 * The copy describes what the photographs show and nothing else, plus the
 * sizes the shop has stated (round 41 cm x 45 cm, square 41 cm x 41 cm); no
 * fibre content until the shop has it to state.
 *
 * @package CosyPaw
 */

declare(strict_types=1);

namespace Theme;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Pillows.
 */
final class Pillows extends ProductLine {

	/**
	 * Bump when a product is added to ITEMS.
	 */
	public const VERSION = 6;

	/**
	 * Option recording which registry version this install has been brought up to.
	 */
	protected const OPTION = 'cosypaw_pillows_version';

	/**
	 * Option: ITEMS key => WooCommerce product id.
	 */
	public const MAP_OPTION = 'cosypaw_pillow_map';

	/**
	 * Product category the pillows are filed under.
	 */
	public const CATEGORY = 'cuddle-puff-jastuci';

	/**
	 * Its name — a database value, stored in the source language.
	 */
	protected const CATEGORY_NAME = 'Cuddle Puff jastuci';

	/**
	 * Launch price (RSD) of one pillow, any shape. Written once, at
	 * creation; wp-admin owns it after.
	 */
	public const PRICE = 1599;

	/**
	 * Launch price (RSD) of the premium "Šarenko". Same rule as PRICE.
	 */
	public const PREMIUM_PRICE = 1890;

	/**
	 * Theme directory the photographs ship in.
	 */
	protected const IMAGE_DIR = 'assets/pillows/';

	/**
	 * Theme directory the swatch heads ship in: a small round crop of each
	 * colour's photograph, shown in place of its colour dot (an item's `head`).
	 */
	protected const HEAD_DIR = 'assets/pillows/glave/';

	/**
	 * Group keys.
	 */
	public const ROUND   = 'kruzic';
	public const SQUARE  = 'kockasti';
	public const FLOWER  = 'cvetic';
	public const PETAL   = 'latica';
	public const SMILEY  = 'smajli';
	public const RAINBOW = 'sarenko';

	/**
	 * The shapes' group photographs, file => alt.
	 */
	private const ROUND_FAMILY  = array( 'cuddle-puff-jastuci-kruzici-svih-boja.webp' => 'Šest Cuddle Puff jastuka u obliku kružića, u braon, sivoj, žutoj, roze i zelenoj boji, poređani na travi' );
	private const SQUARE_FAMILY = array( 'cuddle-puff-jastuci-kockasti-svih-boja.webp' => 'Tri kockasta Cuddle Puff jastuka, roze, braon i sivi, na krem sofi' );
	private const FLOWER_FAMILY = array( 'cuddle-puff-jastuci-cvetici-svih-boja.webp' => 'Šest Cuddle Puff jastuka u obliku cvetića, u mint zelenoj, žutoj, sivoj i roze boji, poređani na travi' );

	/**
	 * Collages of the colours (2026-12-22), for the products created since:
	 * the Cvetić's group photograph still shows the roze that became a Latica.
	 */
	private const FLUFFY_FAMILY = array( 'cuddle-puff-jastuci-cvetici-cupavi-svih-boja.webp' => 'Šest čupavih Cuddle Puff jastuka Cvetić u beloj, narandžastoj, ljubičastoj, sivoj, mint zelenoj i žutoj boji, na travi' );
	private const PETAL_FAMILY  = array( 'cuddle-puff-jastuci-latice-svih-boja.webp' => 'Pet Cuddle Puff jastuka Latica od rebrastog pliša, u roze, sivoj, zelenoj, lila boji i boji breskve, na travi' );

	/**
	 * The pillow page's parts, in order: title => group keys, in card order.
	 * Three shapes a part, so each is one row of three cards; the faces lead
	 * (Smajli has embroidered eyes too). A group on no list is left off the
	 * page (the Dugonja has its own part).
	 */
	public const SECTIONS = array(
		'Jastuci sa okicama' => array( self::ROUND, self::SQUARE, self::SMILEY ),
		'Jastuci cvetovi'    => array( self::FLOWER, self::PETAL, self::RAINBOW ),
	);

	/**
	 * The shapes the front page shows, in order, the Dugonja aside: two rows
	 * of three, the faces first, as on the pillow page.
	 */
	public const FRONT_PAGE = array( self::ROUND, self::SQUARE, self::SMILEY, self::FLOWER, self::PETAL, self::RAINBOW );

	/**
	 * Long description of the square pillows: DESCRIPTION plus their size.
	 */
	private const SQUARE_DESCRIPTION = 'Cuddle Puff jastuci su punašni, mekani jastuci od rebraste plišane tkanine, sa vezenim okicama, žutim kljunićem i plišanim zelenim listićem na vrhu. Talasaste ivice su obrubljene svetlom, čupavom tkaninom, a sa strane je omčica za kačenje. Dimenzije kockastog jastuka su 41 cm x 41 cm. Možeš ga staviti na stolicu ili fotelju, na sofu kao ukrasni jastuk ili u dečiju sobu kao plišanog druga.';

	/**
	 * Long description of the flowers, which have none of what DESCRIPTION
	 * lists: no eyes, beak, leaf, trimmed edge or hanging loop.
	 */
	private const FLOWER_DESCRIPTION = 'Cuddle Puff jastuk Cvetić je punašan, mekan plišani jastuk u obliku cveta, sa prošivenim laticama i okruglom sredinom u drugoj boji. Možeš ga staviti na stolicu ili fotelju, na sofu ili krevet kao ukrasni jastuk ili u dečiju sobu kao plišanog druga.';

	/**
	 * Long description of the Latica: ribbed plush, five heart-shaped petals,
	 * a cream centre. No face, trimmed edge or loop; no size or fibre.
	 */
	private const PETAL_DESCRIPTION = 'Cuddle Puff jastuk Latica je punašan, mekan jastuk od rebrastog pliša, u obliku cveta sa pet latica u obliku srca oko krem sredine. Možeš ga staviti na stolicu ili fotelju, na sofu ili krevet kao ukrasni jastuk ili u dečiju sobu kao plišanog druga.';

	/**
	 * Long description of the Smajli: a flower whose round centre is an embroidered
	 * smiling face. No beak, leaf, trimmed edge or hanging loop; no size or fibre.
	 */
	private const SMILEY_DESCRIPTION = 'Cuddle Puff jastuk Smajli je punašan, mekan plišani jastuk u obliku cveta, sa prošivenim laticama. Na okrugloj sredini je vezeno nasmejano lice sa okicama i rumenim obrazima. Možeš ga staviti na stolicu ili fotelju, na sofu ili krevet kao ukrasni jastuk ili u dečiju sobu kao plišanog druga.';

	/**
	 * Long description of the premium Šarenko: a flower of five colourful
	 * petals around a face, with none of what DESCRIPTION lists (beak, leaf,
	 * trimmed edge, hanging loop). Sizes and fibre are not stated.
	 */
	private const RAINBOW_DESCRIPTION = 'Cuddle Puff Premium jastuk Šarenko je punašan, mekan plišani jastuk u obliku cveta. Ima pet šarenih latica (fuksija, tirkizna, žuta, lila i breskva) oko okrugle braon sredine, koja mu je i lice: krem njuškica, vezene okice, isplažen roze jezičak i rumeni obrazi. Na stomaku ima vezeno roze srce sa brkicama, a mali ušići i nožice ga drže uspravno. Možeš ga staviti na sofu ili krevet kao ukrasni jastuk, na stolicu ili fotelju ili u dečiju sobu kao plišanog druga.';

	/**
	 * See ProductLine::REWORDED. 2026-12-22: the ribbed roze flower is a
	 * Latica now, no longer a Cvetić; its page moves to the Latica's slug
	 * (WordPress redirects the old one). Its key stays, so orders and bundle
	 * picks that name it still read.
	 *
	 * @var array<string,array<string,string|string[]>>
	 */
	protected const REWORDED = array(
		'cvetic-roze' => array(
			'name'            => 'Cuddle Puff jastuk Cvetić, roze',
			'slug'            => 'cuddle-puff-jastuk-cvetic-roze',
			'alt'             => 'Roze Cuddle Puff jastuk u obliku cvetića od rebrastog pliša, sa krem sredinom, na travi',
			'short'           => 'Mekani jastuk u obliku cvetića od rebrastog pliša, u toploj roze boji, sa zaobljenim laticama i krem sredinom. Za stolicu, fotelju, sofu ili dečiju sobu.',
			'description'     => array(
				'Cuddle Puff jastuk Cvetić je punašan, mekan plišani jastuk u obliku cveta, sa prošivenim laticama i okruglom sredinom u drugoj boji. Možeš ga staviti na stolicu ili fotelju, na sofu ili krevet kao ukrasni jastuk ili u dečiju sobu kao plišanog druga.',
				'Cuddle Puff jastuk Cvetić je punašan, mekan plišani jastuk u obliku cveta, sa prošivenim laticama i okruglom sredinom u drugoj boji. Jednako lepo stoji kao jastuk za stolicu ili fotelju, kao ukrasni jastuk na sofi ili krevetu i kao plišani drug u dečijoj sobi — i unosi boju i osmeh u svaki kutak doma.',
			),
			'seo_title'       => 'Cuddle Puff Jastuk Cvetić, Roze | Jastuk u Obliku Cveta',
			'seo_description' => 'Roze Cuddle Puff jastuk u obliku cveta, od rebrastog pliša, sa krem sredinom. Mekan jastuk za stolicu, fotelju ili dečiju sobu. Plaćanje pouzećem!',
		),
	);

	/**
	 * See ProductLine::OLD_DESCRIPTIONS. The round/square, flower, Smajli and
	 * Šarenko descriptions before 2026-12-07.
	 */
	protected const OLD_DESCRIPTIONS = array(
		'Cuddle Puff jastuci su punašni, mekani jastuci od rebraste plišane tkanine, sa vezenim okicama, žutim kljunićem i plišanim zelenim listićem na vrhu. Talasaste ivice obrubljene su svetlom, čupavom tkaninom, a sa strane je omčica za kačenje. Dimenzije kružića su 41 cm x 45 cm. Jednako lepo stoje kao jastuk za stolicu ili fotelju, kao ukrasni jastuk na sofi i kao plišani drug u dečijoj sobi — i unose osmeh u svaki kutak doma.',
		'Cuddle Puff jastuci su punašni, mekani jastuci od rebraste plišane tkanine, sa vezenim okicama, žutim kljunićem i plišanim zelenim listićem na vrhu. Talasaste ivice obrubljene su svetlom, čupavom tkaninom, a sa strane je omčica za kačenje. Dimenzije kockastog jastuka su 41 cm x 41 cm. Jednako lepo stoje kao jastuk za stolicu ili fotelju, kao ukrasni jastuk na sofi i kao plišani drug u dečijoj sobi — i unose osmeh u svaki kutak doma.',
		'Cuddle Puff jastuk Cvetić je punašan, mekan plišani jastuk u obliku cveta, sa prošivenim laticama i okruglom sredinom u drugoj boji. Jednako lepo stoji kao jastuk za stolicu ili fotelju, kao ukrasni jastuk na sofi ili krevetu i kao plišani drug u dečijoj sobi — i unosi boju i osmeh u svaki kutak doma.',
		'Cuddle Puff jastuk Smajli je punašan, mekan plišani jastuk u obliku cveta, sa prošivenim laticama i okruglom sredinom na kojoj je vezeno nasmejano lice — okice, osmeh i rumeni obrazi. Jednako lepo stoji kao jastuk za stolicu ili fotelju, kao ukrasni jastuk na sofi ili krevetu i kao plišani drug u dečijoj sobi — i unosi osmeh u svaki kutak doma.',
		'Cuddle Puff Premium jastuk Šarenko je punašan, mekan plišani jastuk u obliku cveta, sa pet šarenih latica — fuksija, tirkiznom, žutom, lila i breskva — oko okrugle braon sredine koja je ujedno i slatko lice. Ima krem njuškicu, vezene okice, isplažen roze jezičak i rumene obraze, a na stomaku vezeno roze srce sa brkicama. Mali ušići i nožice drže ga uspravno, kao pravog plišanog drugara. Jednako lepo stoji kao ukrasni jastuk na sofi ili krevetu, kao jastuk za stolicu ili fotelju i kao plišani drug u dečijoj sobi — i unosi boju i osmeh u svaki kutak doma.',
	);

	/**
	 * Key => product definition. Names, colours and copy are Serbian database
	 * values that also serve as msgids, so the storefront can translate them
	 * while they are unedited.
	 *
	 * @var array<string,array<string,mixed>>
	 */
	public const ITEMS = array(
		'kruzic-braon'    => array(
			'name'            => 'Cuddle Puff jastuk Kružić, braon',
			'slug'            => 'cuddle-puff-jastuk-kruzic-braon',
			'group'           => self::ROUND,
			'color'           => 'Braon',
			'swatch'          => '#b08a62',
			'head'            => 'kruzic-braon.webp',
			'image'           => 'cuddle-puff-jastuk-kruzic-braon.webp',
			'alt'             => 'Braon Cuddle Puff jastuk u obliku kružića sa vezenim okicama, žutim kljunićem i zelenim listićem, na travi',
			'gallery'         => self::ROUND_FAMILY,
			'short'           => 'Mekani plišani jastuk u obliku kružića, u toploj braon boji, sa vezenim okicama, kljunićem i zelenim listićem. Za stolicu, fotelju, sofu ili dečiju sobu.',
			'seo_title'       => 'Cuddle Puff Jastuk Kružić, Braon | Plišani Jastuk za Sedenje',
			'seo_description' => 'Braon Cuddle Puff jastuk u obliku kružića, sa vezenim okicama i listićem. Mekan jastuk za stolicu, fotelju ili dečiju sobu. Plaćanje pouzećem!',
		),
		'kruzic-sivi'     => array(
			'name'            => 'Cuddle Puff jastuk Kružić, sivi',
			'slug'            => 'cuddle-puff-jastuk-kruzic-sivi',
			'group'           => self::ROUND,
			'color'           => 'Siva',
			'swatch'          => '#9b9a97',
			'head'            => 'kruzic-sivi.webp',
			'image'           => 'cuddle-puff-jastuk-kruzic-sivi.webp',
			'alt'             => 'Sivi Cuddle Puff jastuk u obliku kružića sa vezenim okicama, žutim kljunićem i zelenim listićem, na travi',
			'gallery'         => self::ROUND_FAMILY,
			'short'           => 'Mekani plišani jastuk u obliku kružića, u nežnoj sivoj boji, sa vezenim okicama, kljunićem i zelenim listićem. Za stolicu, fotelju, sofu ili dečiju sobu.',
			'seo_title'       => 'Cuddle Puff Jastuk Kružić, Sivi | Plišani Jastuk za Sedenje',
			'seo_description' => 'Sivi Cuddle Puff jastuk u obliku kružića, sa vezenim okicama i listićem. Mekan jastuk za stolicu, fotelju ili dečiju sobu. Plaćanje pouzećem!',
		),
		'kruzic-zuti'     => array(
			'name'            => 'Cuddle Puff jastuk Kružić, žuti',
			'slug'            => 'cuddle-puff-jastuk-kruzic-zuti',
			'group'           => self::ROUND,
			'color'           => 'Žuta',
			'swatch'          => '#f0b417',
			'head'            => 'kruzic-zuti.webp',
			'image'           => 'cuddle-puff-jastuk-kruzic-zuti.webp',
			'alt'             => 'Žuti Cuddle Puff jastuk u obliku kružića sa vezenim okicama, kljunićem i zelenim listićem, na travi',
			'gallery'         => self::ROUND_FAMILY,
			'short'           => 'Mekani plišani jastuk u obliku kružića, u veseloj žutoj boji, sa vezenim okicama, kljunićem i zelenim listićem. Za stolicu, fotelju, sofu ili dečiju sobu.',
			'seo_title'       => 'Cuddle Puff Jastuk Kružić, Žuti | Plišani Jastuk za Sedenje',
			'seo_description' => 'Žuti Cuddle Puff jastuk u obliku kružića, sa vezenim okicama i listićem. Mekan jastuk za stolicu, fotelju ili dečiju sobu. Plaćanje pouzećem!',
		),
		'kruzic-zeleni'   => array(
			'name'            => 'Cuddle Puff jastuk Kružić, zeleni',
			'slug'            => 'cuddle-puff-jastuk-kruzic-zeleni',
			'group'           => self::ROUND,
			'color'           => 'Zelena',
			'swatch'          => '#a8bc55',
			'head'            => 'kruzic-zeleni.webp',
			'image'           => 'cuddle-puff-jastuk-kruzic-zeleni.webp',
			'alt'             => 'Svetlozeleni Cuddle Puff jastuk u obliku kružića sa vezenim okicama, žutim kljunićem i listićem, na travi',
			'gallery'         => self::ROUND_FAMILY,
			'short'           => 'Mekani plišani jastuk u obliku kružića, u svetloj zelenoj boji, sa vezenim okicama, kljunićem i listićem. Za stolicu, fotelju, sofu ili dečiju sobu.',
			'seo_title'       => 'Cuddle Puff Jastuk Kružić, Zeleni | Plišani Jastuk za Sedenje',
			'seo_description' => 'Zeleni Cuddle Puff jastuk u obliku kružića, sa vezenim okicama i listićem. Mekan jastuk za stolicu, fotelju ili dečiju sobu. Plaćanje pouzećem!',
		),
		'kruzic-roze'     => array(
			'name'            => 'Cuddle Puff jastuk Kružić, roze',
			'slug'            => 'cuddle-puff-jastuk-kruzic-roze',
			'group'           => self::ROUND,
			'color'           => 'Roze',
			'swatch'          => '#e7a3a6',
			'head'            => 'kruzic-roze.webp',
			'image'           => 'cuddle-puff-jastuk-kruzic-roze.webp',
			'alt'             => 'Roze Cuddle Puff jastuk u obliku kružića sa vezenim okicama, žutim kljunićem i zelenim listićem, na travi',
			'gallery'         => self::ROUND_FAMILY,
			'short'           => 'Mekani plišani jastuk u obliku kružića, u nežnoj roze boji, sa vezenim okicama, kljunićem i zelenim listićem. Za stolicu, fotelju, sofu ili dečiju sobu.',
			'seo_title'       => 'Cuddle Puff Jastuk Kružić, Roze | Plišani Jastuk za Sedenje',
			'seo_description' => 'Roze Cuddle Puff jastuk u obliku kružića, sa vezenim okicama i listićem. Mekan jastuk za stolicu, fotelju ili dečiju sobu. Plaćanje pouzećem!',
		),
		'kockasti-roze'   => array(
			'name'            => 'Cuddle Puff jastuk Kockasti, roze',
			'slug'            => 'cuddle-puff-jastuk-kockasti-roze',
			'group'           => self::SQUARE,
			'color'           => 'Roze',
			'swatch'          => '#d690a4',
			'head'            => 'kockasti-roze.webp',
			'image'           => 'cuddle-puff-jastuk-kockasti-roze.webp',
			'alt'             => 'Roze kockasti Cuddle Puff jastuk sa talasastim ivicama, vezenim okicama i zelenim listićem, na krem fotelji',
			'gallery'         => self::SQUARE_FAMILY,
			'short'           => 'Mekani plišani kockasti jastuk sa talasastim ivicama, u roze boji, sa vezenim okicama, kljunićem i zelenim listićem. Jastuk za stolicu, fotelju ili sofu.',
			'description'     => self::SQUARE_DESCRIPTION,
			'seo_title'       => 'Cuddle Puff Kockasti Jastuk, Roze | Jastuk za Stolicu i Sofu',
			'seo_description' => 'Roze kockasti Cuddle Puff jastuk sa vezenim okicama i listićem. Mekan ukrasni jastuk za stolicu, fotelju ili sofu. Plaćanje pouzećem!',
		),
		'kockasti-braon'  => array(
			'name'            => 'Cuddle Puff jastuk Kockasti, braon',
			'slug'            => 'cuddle-puff-jastuk-kockasti-braon',
			'group'           => self::SQUARE,
			'color'           => 'Braon',
			'swatch'          => '#b89a7c',
			'head'            => 'kockasti-braon.webp',
			'image'           => 'cuddle-puff-jastuk-kockasti-braon.webp',
			'alt'             => 'Svetlobraon kockasti Cuddle Puff jastuk sa talasastim ivicama, vezenim okicama i zelenim listićem, na krem fotelji',
			'gallery'         => self::SQUARE_FAMILY,
			'short'           => 'Mekani plišani kockasti jastuk sa talasastim ivicama, u svetloj braon boji, sa vezenim okicama, kljunićem i zelenim listićem. Jastuk za stolicu, fotelju ili sofu.',
			'description'     => self::SQUARE_DESCRIPTION,
			'seo_title'       => 'Cuddle Puff Kockasti Jastuk, Braon | Jastuk za Stolicu i Sofu',
			'seo_description' => 'Braon kockasti Cuddle Puff jastuk sa vezenim okicama i listićem. Mekan ukrasni jastuk za stolicu, fotelju ili sofu. Plaćanje pouzećem!',
		),
		'kockasti-sivi'   => array(
			'name'            => 'Cuddle Puff jastuk Kockasti, sivi',
			'slug'            => 'cuddle-puff-jastuk-kockasti-sivi',
			'group'           => self::SQUARE,
			'color'           => 'Siva',
			'swatch'          => '#9a9a9a',
			'head'            => 'kockasti-sivi.webp',
			'image'           => 'cuddle-puff-jastuk-kockasti-sivi.webp',
			'alt'             => 'Sivi kockasti Cuddle Puff jastuk sa talasastim ivicama, vezenim okicama i zelenim listićem, na krem fotelji',
			'gallery'         => self::SQUARE_FAMILY,
			'short'           => 'Mekani plišani kockasti jastuk sa talasastim ivicama, u sivoj boji, sa vezenim okicama, kljunićem i zelenim listićem. Jastuk za stolicu, fotelju ili sofu.',
			'description'     => self::SQUARE_DESCRIPTION,
			'seo_title'       => 'Cuddle Puff Kockasti Jastuk, Sivi | Jastuk za Stolicu i Sofu',
			'seo_description' => 'Sivi kockasti Cuddle Puff jastuk sa vezenim okicama i listićem. Mekan ukrasni jastuk za stolicu, fotelju ili sofu. Plaćanje pouzećem!',
		),
		'cvetic-zuti'     => array(
			'name'            => 'Cuddle Puff jastuk Cvetić, žuti',
			'slug'            => 'cuddle-puff-jastuk-cvetic-zuti',
			'group'           => self::FLOWER,
			'color'           => 'Žuta',
			'swatch'          => '#efd76a',
			'head'            => 'cvetic-zuti.webp',
			'image'           => 'cuddle-puff-jastuk-cvetic-zuti.webp',
			'alt'             => 'Žuti Cuddle Puff jastuk u obliku cvetića sa lila sredinom, na travi',
			'gallery'         => self::FLOWER_FAMILY,
			'short'           => 'Mekani plišani jastuk u obliku cvetića, u nežnoj žutoj boji, sa zaobljenim laticama i lila sredinom. Za stolicu, fotelju, sofu ili dečiju sobu.',
			'description'     => self::FLOWER_DESCRIPTION,
			'seo_title'       => 'Cuddle Puff Jastuk Cvetić, Žuti | Jastuk u Obliku Cveta',
			'seo_description' => 'Žuti Cuddle Puff jastuk u obliku cveta, sa lila sredinom. Mekan plišani jastuk za stolicu, fotelju ili dečiju sobu. Plaćanje pouzećem!',
		),
		'cvetic-zeleni'   => array(
			'name'            => 'Cuddle Puff jastuk Cvetić, zeleni',
			'slug'            => 'cuddle-puff-jastuk-cvetic-zeleni',
			'group'           => self::FLOWER,
			'color'           => 'Zelena',
			'swatch'          => '#a9e6c1',
			'head'            => 'cvetic-zeleni.webp',
			'image'           => 'cuddle-puff-jastuk-cvetic-zeleni.webp',
			'alt'             => 'Mint zeleni Cuddle Puff jastuk u obliku cvetića sa žutom sredinom, na travi',
			'gallery'         => self::FLOWER_FAMILY,
			'short'           => 'Mekani plišani jastuk u obliku cvetića, u nežnoj mint zelenoj boji, sa izduženim laticama i žutom sredinom. Za stolicu, fotelju, sofu ili dečiju sobu.',
			'description'     => self::FLOWER_DESCRIPTION,
			'seo_title'       => 'Cuddle Puff Jastuk Cvetić, Zeleni | Jastuk u Obliku Cveta',
			'seo_description' => 'Mint zeleni Cuddle Puff jastuk u obliku cveta, sa žutom sredinom. Mekan plišani jastuk za stolicu, fotelju ili dečiju sobu. Plaćanje pouzećem!',
		),
		'cvetic-sivi'     => array(
			'name'            => 'Cuddle Puff jastuk Cvetić, sivi',
			'slug'            => 'cuddle-puff-jastuk-cvetic-sivi',
			'group'           => self::FLOWER,
			'color'           => 'Siva',
			'swatch'          => '#b3b5b1',
			'head'            => 'cvetic-sivi.webp',
			'image'           => 'cuddle-puff-jastuk-cvetic-sivi.webp',
			'alt'             => 'Sivi Cuddle Puff jastuk u obliku cvetića sa belom sredinom, na travi',
			'gallery'         => self::FLOWER_FAMILY,
			'short'           => 'Mekani plišani jastuk u obliku cvetića, u nežnoj sivoj boji, sa izduženim laticama i belom sredinom. Za stolicu, fotelju, sofu ili dečiju sobu.',
			'description'     => self::FLOWER_DESCRIPTION,
			'seo_title'       => 'Cuddle Puff Jastuk Cvetić, Sivi | Jastuk u Obliku Cveta',
			'seo_description' => 'Sivi Cuddle Puff jastuk u obliku cveta, sa belom sredinom. Mekan plišani jastuk za stolicu, fotelju ili dečiju sobu. Plaćanje pouzećem!',
		),
		'cvetic-beli' => array(
			'name'            => 'Cuddle Puff jastuk Cvetić, beli',
			'slug'            => 'cuddle-puff-jastuk-cvetic-beli',
			'group'           => self::FLOWER,
			'color'           => 'Bela',
			'swatch'          => '#f4f1ea',
			'head'            => 'cvetic-beli.webp',
			'image'           => 'cuddle-puff-jastuk-cvetic-beli.webp',
			'alt'             => 'Beli čupavi Cuddle Puff jastuk u obliku cvetića sa osam latica i narandžastom sredinom, na travi',
			'gallery'         => self::FLUFFY_FAMILY,
			'short'           => 'Mekani čupavi jastuk u obliku cvetića, u beloj boji, sa izduženim laticama i narandžastom sredinom, kao bela rada. Za stolicu, fotelju, sofu ili dečiju sobu.',
			'description'     => self::FLOWER_DESCRIPTION,
			'seo_title'       => 'Cuddle Puff Jastuk Cvetić, Beli | Jastuk u Obliku Rade',
			'seo_description' => 'Beli Cuddle Puff jastuk u obliku cveta, sa narandžastom sredinom, kao bela rada. Mekan plišani jastuk za stolicu, fotelju ili dečiju sobu. Plaćanje pouzećem!',
		),
		'cvetic-narandzasti' => array(
			'name'            => 'Cuddle Puff jastuk Cvetić, narandžasti',
			'slug'            => 'cuddle-puff-jastuk-cvetic-narandzasti',
			'group'           => self::FLOWER,
			'color'           => 'Narandžasta',
			'swatch'          => '#ee7d1e',
			'head'            => 'cvetic-narandzasti.webp',
			'image'           => 'cuddle-puff-jastuk-cvetic-narandzasti.webp',
			'alt'             => 'Narandžasti čupavi Cuddle Puff jastuk u obliku cvetića sa osam latica i belom sredinom, na travi',
			'gallery'         => self::FLUFFY_FAMILY,
			'short'           => 'Mekani čupavi jastuk u obliku cvetića, u jarkoj narandžastoj boji, sa izduženim laticama i belom sredinom. Za stolicu, fotelju, sofu ili dečiju sobu.',
			'description'     => self::FLOWER_DESCRIPTION,
			'seo_title'       => 'Cuddle Puff Jastuk Cvetić, Narandžasti | Jastuk u Obliku Cveta',
			'seo_description' => 'Narandžasti Cuddle Puff jastuk u obliku cveta, sa belom sredinom. Mekan plišani jastuk za stolicu, fotelju ili dečiju sobu. Plaćanje pouzećem!',
		),
		'cvetic-ljubicasti' => array(
			'name'            => 'Cuddle Puff jastuk Cvetić, ljubičasti',
			'slug'            => 'cuddle-puff-jastuk-cvetic-ljubicasti',
			'group'           => self::FLOWER,
			'color'           => 'Ljubičasta',
			'swatch'          => '#a682e2',
			'head'            => 'cvetic-ljubicasti.webp',
			'image'           => 'cuddle-puff-jastuk-cvetic-ljubicasti.webp',
			'alt'             => 'Ljubičasti čupavi Cuddle Puff jastuk u obliku cvetića sa osam latica i roze sredinom, na travi',
			'gallery'         => self::FLUFFY_FAMILY,
			'short'           => 'Mekani čupavi jastuk u obliku cvetića, u ljubičastoj boji, sa izduženim laticama i roze sredinom. Za stolicu, fotelju, sofu ili dečiju sobu.',
			'description'     => self::FLOWER_DESCRIPTION,
			'seo_title'       => 'Cuddle Puff Jastuk Cvetić, Ljubičasti | Jastuk u Obliku Cveta',
			'seo_description' => 'Ljubičasti Cuddle Puff jastuk u obliku cveta, sa roze sredinom. Mekan plišani jastuk za stolicu, fotelju ili dečiju sobu. Plaćanje pouzećem!',
		),
		'cvetic-roze' => array(
			'name'            => 'Cuddle Puff jastuk Latica, roze',
			'slug'            => 'cuddle-puff-jastuk-latica-roze',
			'group'           => self::PETAL,
			'color'           => 'Roze',
			'swatch'          => '#de9a93',
			'head'            => 'cvetic-roze.webp',
			'image'           => 'cuddle-puff-jastuk-cvetic-roze.webp',
			'alt'             => 'Roze Cuddle Puff jastuk Latica od rebrastog pliša, sa pet latica u obliku srca i krem sredinom, na travi',
			'gallery'         => self::PETAL_FAMILY,
			'short'           => 'Mekani jastuk Latica od rebrastog pliša, u toploj roze boji, sa pet latica u obliku srca i krem sredinom. Za stolicu, fotelju, sofu ili dečiju sobu.',
			'description'     => self::PETAL_DESCRIPTION,
			'seo_title'       => 'Cuddle Puff Jastuk Latica, Roze | Jastuk u Obliku Cveta',
			'seo_description' => 'Roze Cuddle Puff jastuk Latica od rebrastog pliša, sa krem sredinom. Mekan jastuk u obliku cveta za stolicu, fotelju ili dečiju sobu. Pouzećem!',
		),
		'latica-sivi' => array(
			'name'            => 'Cuddle Puff jastuk Latica, sivi',
			'slug'            => 'cuddle-puff-jastuk-latica-sivi',
			'group'           => self::PETAL,
			'color'           => 'Siva',
			'swatch'          => '#a7a7a9',
			'head'            => 'latica-sivi.webp',
			'image'           => 'cuddle-puff-jastuk-latica-sivi.webp',
			'alt'             => 'Sivi Cuddle Puff jastuk Latica od rebrastog pliša, sa pet latica u obliku srca i krem sredinom, na travi',
			'gallery'         => self::PETAL_FAMILY,
			'short'           => 'Mekani jastuk Latica od rebrastog pliša, u nežnoj sivoj boji, sa pet latica u obliku srca i krem sredinom. Za stolicu, fotelju, sofu ili dečiju sobu.',
			'description'     => self::PETAL_DESCRIPTION,
			'seo_title'       => 'Cuddle Puff Jastuk Latica, Sivi | Jastuk u Obliku Cveta',
			'seo_description' => 'Sivi Cuddle Puff jastuk Latica od rebrastog pliša, sa krem sredinom. Mekan jastuk u obliku cveta za stolicu, fotelju ili dečiju sobu. Pouzećem!',
		),
		'latica-zeleni' => array(
			'name'            => 'Cuddle Puff jastuk Latica, zeleni',
			'slug'            => 'cuddle-puff-jastuk-latica-zeleni',
			'group'           => self::PETAL,
			'color'           => 'Zelena',
			'swatch'          => '#b5bf9c',
			'head'            => 'latica-zeleni.webp',
			'image'           => 'cuddle-puff-jastuk-latica-zeleni.webp',
			'alt'             => 'Maslinasto zeleni Cuddle Puff jastuk Latica od rebrastog pliša, sa pet latica u obliku srca i krem sredinom, na travi',
			'gallery'         => self::PETAL_FAMILY,
			'short'           => 'Mekani jastuk Latica od rebrastog pliša, u maslinasto zelenoj boji, sa pet latica u obliku srca i krem sredinom. Za stolicu, fotelju, sofu ili dečiju sobu.',
			'description'     => self::PETAL_DESCRIPTION,
			'seo_title'       => 'Cuddle Puff Jastuk Latica, Zeleni | Jastuk u Obliku Cveta',
			'seo_description' => 'Zeleni Cuddle Puff jastuk Latica od rebrastog pliša, sa krem sredinom. Mekan jastuk u obliku cveta za stolicu, fotelju ili dečiju sobu. Pouzećem!',
		),
		'latica-lila' => array(
			'name'            => 'Cuddle Puff jastuk Latica, lila',
			'slug'            => 'cuddle-puff-jastuk-latica-lila',
			'group'           => self::PETAL,
			'color'           => 'Lila',
			'swatch'          => '#b8a0c6',
			'head'            => 'latica-lila.webp',
			'image'           => 'cuddle-puff-jastuk-latica-lila.webp',
			'alt'             => 'Lila Cuddle Puff jastuk Latica od rebrastog pliša, sa pet latica u obliku srca i krem sredinom, na travi',
			'gallery'         => self::PETAL_FAMILY,
			'short'           => 'Mekani jastuk Latica od rebrastog pliša, u nežnoj lila boji, sa pet latica u obliku srca i krem sredinom. Za stolicu, fotelju, sofu ili dečiju sobu.',
			'description'     => self::PETAL_DESCRIPTION,
			'seo_title'       => 'Cuddle Puff Jastuk Latica, Lila | Jastuk u Obliku Cveta',
			'seo_description' => 'Lila Cuddle Puff jastuk Latica od rebrastog pliša, sa krem sredinom. Mekan jastuk u obliku cveta za stolicu, fotelju ili dečiju sobu. Pouzećem!',
		),
		'latica-breskva' => array(
			'name'            => 'Cuddle Puff jastuk Latica, breskva',
			'slug'            => 'cuddle-puff-jastuk-latica-breskva',
			'group'           => self::PETAL,
			'color'           => 'Breskva',
			'swatch'          => '#e2b394',
			'head'            => 'latica-breskva.webp',
			'image'           => 'cuddle-puff-jastuk-latica-breskva.webp',
			'alt'             => 'Cuddle Puff jastuk Latica boje breskve, od rebrastog pliša, sa pet latica u obliku srca i krem sredinom, na travi',
			'gallery'         => self::PETAL_FAMILY,
			'short'           => 'Mekani jastuk Latica od rebrastog pliša, u boji breskve, sa pet latica u obliku srca i krem sredinom. Za stolicu, fotelju, sofu ili dečiju sobu.',
			'description'     => self::PETAL_DESCRIPTION,
			'seo_title'       => 'Cuddle Puff Jastuk Latica, Breskva | Jastuk u Obliku Cveta',
			'seo_description' => 'Cuddle Puff jastuk Latica boje breskve, od rebrastog pliša, sa krem sredinom. Mekan jastuk u obliku cveta za stolicu, fotelju ili dečiju sobu. Pouzećem!',
		),
		'smajli-zuti'     => array(
			'name'            => 'Cuddle Puff jastuk Smajli, žuti',
			'slug'            => 'cuddle-puff-jastuk-smajli-zuti',
			'group'           => self::SMILEY,
			'color'           => 'Žuta',
			'swatch'          => '#f2b705',
			'head'            => 'smajli-zuti.webp',
			'image'           => 'cuddle-puff-jastuk-smajli-zuti.webp',
			'alt'             => 'Žuti Cuddle Puff jastuk Smajli u obliku cveta sa krem licem, vezenim okicama i osmehom, na sofi pored karirastog jastuka',
			'short'           => 'Mekani plišani jastuk u obliku cveta sa vezenim nasmejanim licem, u veseloj žutoj boji. Za sofu, fotelju, krevet ili dečiju sobu.',
			'description'     => self::SMILEY_DESCRIPTION,
			'seo_title'       => 'Cuddle Puff Jastuk Smajli, Žuti | Jastuk u Obliku Cveta',
			'seo_description' => 'Žuti Cuddle Puff jastuk Smajli u obliku cveta, sa vezenim nasmejanim licem. Mekan plišani jastuk za sofu, fotelju ili dečiju sobu. Plaćanje pouzećem!',
		),
		'smajli-beli'     => array(
			'name'            => 'Cuddle Puff jastuk Smajli, beli',
			'slug'            => 'cuddle-puff-jastuk-smajli-beli',
			'group'           => self::SMILEY,
			'color'           => 'Bela',
			'swatch'          => '#f3eee4',
			'head'            => 'smajli-beli.webp',
			'image'           => 'cuddle-puff-jastuk-smajli-beli.webp',
			'alt'             => 'Beli Cuddle Puff jastuk Smajli u obliku cveta sa žutom sredinom i vezenim nasmejanim licem, na sivoj sofi pored žutog jastuka',
			'short'           => 'Mekani plišani jastuk u obliku cveta sa vezenim nasmejanim licem, u beloj boji, sa žutom sredinom. Za sofu, fotelju, krevet ili dečiju sobu.',
			'description'     => self::SMILEY_DESCRIPTION,
			'seo_title'       => 'Cuddle Puff Jastuk Smajli, Beli | Jastuk u Obliku Cveta',
			'seo_description' => 'Beli Cuddle Puff jastuk Smajli u obliku cveta, sa vezenim nasmejanim licem. Mekan plišani jastuk za sofu, fotelju ili dečiju sobu. Plaćanje pouzećem!',
		),
		'smajli-roze'     => array(
			'name'            => 'Cuddle Puff jastuk Smajli, roze',
			'slug'            => 'cuddle-puff-jastuk-smajli-roze',
			'group'           => self::SMILEY,
			'color'           => 'Roze',
			'swatch'          => '#e08aa0',
			'head'            => 'smajli-roze.webp',
			'image'           => 'cuddle-puff-jastuk-smajli-roze.webp',
			'alt'             => 'Roze Cuddle Puff jastuk Smajli u obliku cveta sa krem licem i vezenim osmehom, na sofi pored jastuka sa šapicama',
			'short'           => 'Mekani plišani jastuk u obliku cveta sa vezenim nasmejanim licem, u nežnoj roze boji. Za sofu, fotelju, krevet ili dečiju sobu.',
			'description'     => self::SMILEY_DESCRIPTION,
			'seo_title'       => 'Cuddle Puff Jastuk Smajli, Roze | Jastuk u Obliku Cveta',
			'seo_description' => 'Roze Cuddle Puff jastuk Smajli u obliku cveta, sa vezenim nasmejanim licem. Mekan plišani jastuk za sofu, fotelju ili dečiju sobu. Plaćanje pouzećem!',
		),
		'smajli-braon'    => array(
			'name'            => 'Cuddle Puff jastuk Smajli, braon',
			'slug'            => 'cuddle-puff-jastuk-smajli-braon',
			'group'           => self::SMILEY,
			'color'           => 'Braon',
			'swatch'          => '#b98a56',
			'head'            => 'smajli-braon.webp',
			'image'           => 'cuddle-puff-jastuk-smajli-braon.webp',
			'alt'             => 'Braon Cuddle Puff jastuk Smajli u obliku cveta sa krem licem i vezenim osmehom, na sofi pored karirastog jastuka',
			'short'           => 'Mekani plišani jastuk u obliku cveta sa vezenim nasmejanim licem, u toploj braon boji. Za sofu, fotelju, krevet ili dečiju sobu.',
			'description'     => self::SMILEY_DESCRIPTION,
			'seo_title'       => 'Cuddle Puff Jastuk Smajli, Braon | Jastuk u Obliku Cveta',
			'seo_description' => 'Braon Cuddle Puff jastuk Smajli u obliku cveta, sa vezenim nasmejanim licem. Mekan plišani jastuk za sofu, fotelju ili dečiju sobu. Plaćanje pouzećem!',
		),
		'smajli-lila'     => array(
			'name'            => 'Cuddle Puff jastuk Smajli, lila',
			'slug'            => 'cuddle-puff-jastuk-smajli-lila',
			'group'           => self::SMILEY,
			'color'           => 'Lila',
			'swatch'          => '#b79fd3',
			'head'            => 'smajli-lila.webp',
			'image'           => 'cuddle-puff-jastuk-smajli-lila.webp',
			'alt'             => 'Lila Cuddle Puff jastuk Smajli u obliku cveta sa krem licem i vezenim osmehom, na sofi pored lila karirastog jastuka',
			'short'           => 'Mekani plišani jastuk u obliku cveta sa vezenim nasmejanim licem, u nežnoj lila boji. Za sofu, fotelju, krevet ili dečiju sobu.',
			'description'     => self::SMILEY_DESCRIPTION,
			'seo_title'       => 'Cuddle Puff Jastuk Smajli, Lila | Jastuk u Obliku Cveta',
			'seo_description' => 'Lila Cuddle Puff jastuk Smajli u obliku cveta, sa vezenim nasmejanim licem. Mekan plišani jastuk za sofu, fotelju ili dečiju sobu. Plaćanje pouzećem!',
		),
		'sarenko'         => array(
			'name'            => 'Cuddle Puff Premium jastuk Šarenko',
			'slug'            => 'cuddle-puff-premium-jastuk-sarenko',
			'group'           => self::RAINBOW,
			'color'           => 'Šarena',
			'swatch'          => '#d94fb0',
			'price'           => self::PREMIUM_PRICE,
			'image'           => 'cuddle-puff-premium-jastuk-sarenko.webp',
			'alt'             => 'Premium Cuddle Puff jastuk Šarenko u obliku cveta sa šarenim laticama i vezenim licem, na krem sofi sa roze ćebetom',
			'gallery'         => array( 'cuddle-puff-premium-jastuk-sarenko-na-sofi.webp' => 'Šareni Cuddle Puff jastuk u obliku cveta sa vezenim srcem na stomaku, na sivoj sofi pored roze jastuka i krem ćebeta' ),
			'short'           => 'Premium plišani jastuk u obliku cveta sa pet šarenih latica i slatkim vezenim licem. Za sofu, fotelju, krevet ili dečiju sobu.',
			'description'     => self::RAINBOW_DESCRIPTION,
			'seo_title'       => 'Cuddle Puff Premium Jastuk Šarenko | Šareni Jastuk u Obliku Cveta',
			'seo_description' => 'Premium Cuddle Puff jastuk Šarenko: šareni plišani cvet sa slatkim vezenim licem i srcem. Mekan jastuk za sofu, fotelju ili dečiju sobu. Plaćanje pouzećem!',
		),
	);

	/**
	 * Long description, shared by every pillow that does not bring its own.
	 */
	protected const DESCRIPTION = 'Cuddle Puff jastuci su punašni, mekani jastuci od rebraste plišane tkanine, sa vezenim okicama, žutim kljunićem i plišanim zelenim listićem na vrhu. Talasaste ivice su obrubljene svetlom, čupavom tkaninom, a sa strane je omčica za kačenje. Dimenzije kružića su 41 cm x 45 cm. Možeš ga staviti na stolicu ili fotelju, na sofu kao ukrasni jastuk ili u dečiju sobu kao plišanog druga.';

	/**
	 * groups() output sorted into SECTIONS: translated title => its groups,
	 * in SECTIONS order. A section with nothing on sale is left out.
	 *
	 * @param array<int,array<string,mixed>> $groups groups() output.
	 * @return array<string,array<int,array<string,mixed>>>
	 */
	public static function sections( array $groups ): array {
		$by_key = array_column( $groups, null, 'key' );
		$out    = array();

		foreach ( self::SECTIONS as $title => $keys ) {
			$in = array_values( array_filter( array_map( static fn( string $key ) => $by_key[ $key ] ?? null, $keys ) ) );
			if ( $in ) {
				$out[ self::translate( $title ) ] = $in;
			}
		}

		return $out;
	}

	/**
	 * groups() output cut to the shapes the front page shows, in FRONT_PAGE
	 * order.
	 *
	 * @param array<int,array<string,mixed>> $groups groups() output.
	 * @return array<int,array<string,mixed>>
	 */
	public static function front_page( array $groups ): array {
		$by_key = array_column( $groups, null, 'key' );

		return array_values( array_filter( array_map( static fn( string $key ) => $by_key[ $key ] ?? null, self::FRONT_PAGE ) ) );
	}

	/**
	 * The spec list under a pillow's summary.
	 *
	 * @param string $key ITEMS key of the product on screen.
	 * @return array<string,string>
	 */
	protected function spec_rows( string $key ): array {
		$item = self::ITEMS[ $key ];

		$specs = array(
			__( 'Oblik', 'cosypaw' )   => match ( $item['group'] ) {
				self::SQUARE => __( 'Kockasti, sa talasastim ivicama.', 'cosypaw' ),
				self::FLOWER  => __( 'Cvetić, sa punašnim laticama.', 'cosypaw' ),
				self::PETAL   => __( 'Latica, cvet sa pet latica u obliku srca.', 'cosypaw' ),
				self::SMILEY  => __( 'Smajli, cvet sa nasmejanim licem.', 'cosypaw' ),
				self::RAINBOW => __( 'Cvet sa pet šarenih latica i vezenim licem.', 'cosypaw' ),
				default       => __( 'Kružić, okrugao sa talasastim ivicama.', 'cosypaw' ),
			},
			__( 'Boja', 'cosypaw' )    => self::translate( (string) $item['color'] ),
			__( 'Detalji', 'cosypaw' ) => match ( $item['group'] ) {
				self::FLOWER  => __( 'Prošivene latice i sredina u drugoj boji.', 'cosypaw' ),
				self::PETAL   => __( 'Rebrasti pliš, krem sredina.', 'cosypaw' ),
				self::SMILEY  => __( 'Vezene okice, osmeh i rumeni obrazi, punašne latice.', 'cosypaw' ),
				self::RAINBOW => __( 'Vezene okice, jezičak i srce na stomaku, rumeni obrazi.', 'cosypaw' ),
				default       => __( 'Vezene okice i kljunić, plišani listić, omčica za kačenje.', 'cosypaw' ),
			},
			__( 'Namena', 'cosypaw' )  => __( 'Stolica, fotelja, sofa i dečija soba.', 'cosypaw' ),
			__( 'Dostava', 'cosypaw' ) => __( 'Plaćanje pouzećem, isporuka 2–4 dana širom Srbije.', 'cosypaw' ),
		);

		// Sizes the shop has stated, by shape; the flowers have none yet.
		$size = match ( $item['group'] ) {
			self::SQUARE => __( '41 cm x 41 cm.', 'cosypaw' ),
			self::ROUND  => __( '41 cm x 45 cm.', 'cosypaw' ),
			default      => '',
		};

		if ( '' !== $size ) {
			$specs = array_slice( $specs, 0, 1, true )
				+ array( __( 'Dimenzije', 'cosypaw' ) => $size )
				+ array_slice( $specs, 1, null, true );
		}

		return $specs;
	}
}
