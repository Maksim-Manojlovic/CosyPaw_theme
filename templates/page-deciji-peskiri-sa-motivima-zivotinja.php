<?php
/**
 * Motif collection — "Dečiji peškiri u obliku životinja".
 *
 * The SEO plan's category page: every towel on one page, grouped the way the
 * shop files them, with the hygiene-through-play copy the plan asks for and the
 * package builder underneath so a visitor who arrives from search can buy
 * without going anywhere else.
 *
 * WordPress picks this file for the page whose slug it is named after. That
 * page is created by \Theme\Pages and has no body of its own: everything here
 * is written in the theme, and so translated with everything else.
 *
 * @package CosyPaw
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$storefront = \Theme\Storefront::context( new \Theme\Catalog() );
$products   = $storefront['products'];

/*
 * Heading and lead per subcategory, in the order the page shows them: the
 * bagged towels, the animals, the treats, the cartoon characters, then the
 * flowers. Written here rather than read from the term, because a term name
 * is a Serbian database value and this page is served in three languages.
 * "Peškiri u torbi" gets no lead: what is in the bag is the product page's
 * to describe.
 *
 * The empty key is the towels filed under none of the subcategories. Those
 * are the cartoon characters, which have no subcategory of their own, so the
 * group is headed for what it holds and takes its place in the order rather
 * than trailing the page as "Još peškira".
 */
$cosypaw_group_copy = array(
	'peskiri-u-torbi'   => array(
		'title' => __( 'Peškiri u torbi', 'cosypaw' ),
		'lead'  => '',
	),
	'zivotinjice'       => array(
		'title' => __( 'Peškiri životinjice', 'cosypaw' ),
		'lead'  => __( 'Meki drugari koji čekaju na kuki — dete samo bira svog i raduje mu se posle svakog pranja ruku.', 'cosypaw' ),
	),
	'zalogajcici'       => array(
		'title' => __( 'Zalogajčići', 'cosypaw' ),
		'lead'  => __( 'Voće i poslastice od mikrofibre — vesela sitnica za kupatilo ili kuhinju.', 'cosypaw' ),
	),
	''                  => array(
		'title' => __( 'Peškiri iz vaših omiljenih crtanih filmova', 'cosypaw' ),
		'lead'  => '',
	),
	'cvetici-i-listici' => array(
		'title' => __( 'Cvetići i listići', 'cosypaw' ),
		'lead'  => __( 'Nežni cvetni oblici za mirniji, prirodni kutak.', 'cosypaw' ),
	),
);

$groups = \Theme\Storefront::by_subcategory( $products, array_keys( $cosypaw_group_copy ) );

// Until the shop files its towels into subcategories every motif lands in the
// unfiled group, and the page's own H1 is the only heading that is true of
// all of them.
$cosypaw_only_unfiled = array( '' ) === array_keys( $groups );

$cosypaw_home_link = '<a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html__( 'ručno rađeni peškiri', 'cosypaw' ) . '</a>';
?>

<main id="primary" class="site-main collection" tabindex="-1">

	<section class="section collection__intro">
		<nav class="collection__crumbs" aria-label="<?php esc_attr_e( 'Putanja', 'cosypaw' ); ?>">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Početna', 'cosypaw' ); ?></a>
			<span aria-hidden="true">›</span>
			<span aria-current="page"><?php esc_html_e( 'Dečiji peškiri u obliku životinja', 'cosypaw' ); ?></span>
		</nav>

		<div class="section__head">
			<span class="eyebrow"><?php esc_html_e( 'Kolekcija', 'cosypaw' ); ?></span>
			<h1 class="section__title"><?php esc_html_e( 'Dečiji peškiri u obliku životinja', 'cosypaw' ); ?></h1>
			<p class="section__lead">
				<?php
				echo esc_html(
					sprintf(
						/* translators: 1: how many motifs are on sale, 2: formatted lowest unit price. */
						__( '%1$d ručno rađenih peškira od mikrofibre, sa alkom za kačenje, od %2$s po komadu. Izaberi drugara za svoje dete — kupi jedan ili ih spoji u paket i uštedi.', 'cosypaw' ),
						count( $products ),
						\Theme\Catalog::format_price( (int) $storefront['from_price'] )
					)
				);
				?>
			</p>
		</div>
	</section>

	<?php foreach ( $groups as $cosypaw_slug => $cosypaw_rows ) : ?>
		<?php
		$cosypaw_copy = $cosypaw_group_copy[ $cosypaw_slug ];
		if ( $cosypaw_only_unfiled ) {
			$cosypaw_copy['title'] = '';
		}

		// A link to the subcategory's own page, which otherwise only the
		// product pages' breadcrumbs reached. Not to one too thin to be
		// indexed (\Theme\SeoFallbacks::THIN_CATEGORY).
		$cosypaw_more = '';
		if ( '' !== $cosypaw_slug && '' !== $cosypaw_copy['title'] ) {
			$cosypaw_term = get_term_by( 'slug', $cosypaw_slug, 'product_cat' );
			if ( $cosypaw_term instanceof \WP_Term && (int) $cosypaw_term->count >= \Theme\SeoFallbacks::THIN_CATEGORY ) {
				$cosypaw_link = get_term_link( $cosypaw_term );
				$cosypaw_more = is_string( $cosypaw_link ) ? $cosypaw_link : '';
			}
		}
		?>
		<section class="section collection__group"<?php echo '' !== $cosypaw_slug ? ' id="' . esc_attr( $cosypaw_slug ) . '"' : ''; ?>>
			<?php if ( '' !== $cosypaw_copy['title'] ) : ?>
				<div class="section__head">
					<h2 class="section__title"><?php echo esc_html( $cosypaw_copy['title'] ); ?></h2>
					<?php if ( '' !== $cosypaw_copy['lead'] ) : ?>
						<p class="section__lead"><?php echo esc_html( $cosypaw_copy['lead'] ); ?></p>
					<?php endif; ?>
					<?php if ( '' !== $cosypaw_more ) : ?>
						<p class="collection__more">
							<a href="<?php echo esc_url( $cosypaw_more ); ?>">
								<?php
								/* translators: %s: the group's heading, e.g. "Peškiri životinjice". */
								echo esc_html( sprintf( __( 'Sve na jednom mestu: %s', 'cosypaw' ), $cosypaw_copy['title'] ) );
								?>
							</a>
						</p>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<div class="motifs">
				<?php
				foreach ( $cosypaw_rows as $cosypaw_row ) {
					get_template_part(
						'template-parts/motif-card',
						null,
						array(
							'motif'  => $cosypaw_row,
							'ladder' => $storefront['ladder'],
						)
					);
				}
				?>
			</div>
		</section>
	<?php endforeach; ?>

	<?php
	// The plan's hygiene-through-play copy, rewritten around the motifs the
	// shop actually sells. It ends on the builder below, not on another page.
	?>
	<section id="higijena-kroz-igru" class="section seo-copy">
		<div class="section__head">
			<span class="eyebrow"><?php esc_html_e( 'Zašto oblici', 'cosypaw' ); ?></span>
			<h2 class="section__title"><?php esc_html_e( 'Dečija higijena kroz igru', 'cosypaw' ); ?></h2>
		</div>

		<div class="seo-copy__body">
			<p><?php esc_html_e( 'Dečiji peškiri u obliku životinja su mnogo više od običnog tekstila za kupatilo. Kad dete vidi omiljenog drugara kako ga čeka na kuki, baš na njegovoj visini, pranje ruku prestaje da bude obaveza i postaje igra.', 'cosypaw' ); ?></p>

			<p><?php esc_html_e( 'Zato je peškir za ruke zeka jedan od najomiljenijih: mekan je, prijateljski i deca ga odmah prepoznaju. Sovica podseća na mirne večernje rutine, a panda i kapibarica unose malo smeha u svako jutro.', 'cosypaw' ); ?></p>

			<p><?php esc_html_e( 'Svi peškiri su od plišane mikrofibre, nežne prema koži, koja se brzo suši i ostaje meka i posle mnogo pranja. Alka za kačenje drži peškir uvek nadohvat ruke, pa dete samo briše ruke i gradi higijenske navike koje ostaju. Svaki je šiven ručno, pa nema dva potpuno ista — baš kao ni dece.', 'cosypaw' ); ?></p>

			<p>
				<?php
				echo wp_kses(
					sprintf(
						/* translators: %s: link "ručno rađeni peškiri", to the home page. */
						__( 'Kako nastaju naši %s i šta sve stiže u paketu, pročitaj na početnoj strani.', 'cosypaw' ),
						$cosypaw_home_link
					),
					array( 'a' => array( 'href' => array() ) )
				);
				?>
			</p>

			<?php
			// The plan's one link to the gift-set page. Left out, rather than
			// pointed elsewhere, while that page does not exist.
			$cosypaw_gifts_href = \Theme\Pages::url( 'pokloni' );
			if ( '' !== $cosypaw_gifts_href ) :
				?>
				<p>
					<?php
					echo wp_kses(
						sprintf(
							/* translators: %s: link "poklon setove peškira", to the gift-set page. */
							__( 'Tražiš poklon za bebu ili dete? Pogledaj naše %s — spakovane u CosyPaw kutiju, spremne za predaju.', 'cosypaw' ),
							'<a href="' . esc_url( $cosypaw_gifts_href ) . '">' . esc_html__( 'poklon setove peškira', 'cosypaw' ) . '</a>'
						),
						array( 'a' => array( 'href' => array() ) )
					);
					?>
				</p>
			<?php endif; ?>
		</div>

		<div class="seo-copy__cta">
			<a href="#napravi-paket" class="btn btn--primary"><?php esc_html_e( 'Napravi svoj paket', 'cosypaw' ); ?></a>
		</div>
	</section>

	<?php get_template_part( 'template-parts/packages', null, $storefront ); ?>
</main>

<?php
get_footer();
