<?php
/**
 * Napravi svoj paket — the package builder on a page of its own.
 *
 * Where the front page's hero button goes, and every link from outside the
 * front page that used to land on /#napravi-paket: a product page's "Dodaj u
 * paket", the empty mini cart, the Black Friday popup. A buyer who has pressed "buy"
 * gets the sizes and the towels on the first screen, at an address an ad or
 * an analytics funnel can point at, instead of being scrolled through a
 * landing page they have already read.
 *
 * The front page keeps its own builder, for whoever scrolls down to it. This
 * page is noindexed (\Theme\SeoFallbacks), so it does not compete with it in
 * search. It is created by \Theme\Pages and has no body of its own.
 *
 * @package CosyPaw
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$storefront = \Theme\Storefront::context( new \Theme\Catalog() );
?>

<main id="primary" class="site-main builder-page" tabindex="-1">
	<?php
	get_template_part(
		'template-parts/packages',
		null,
		array( 'as_page' => true ) + $storefront
	);
	?>

	<?php
	// What a first-time buyer asks before paying: delivery, payment, washing.
	get_template_part( 'template-parts/faq' );
	?>
</main>

<?php
get_footer();
