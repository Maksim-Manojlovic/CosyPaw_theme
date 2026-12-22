<?php
/**
 * Cuddle Puff jastuci — "Cuddle Puff jastuci sa okicama".
 *
 * The pillows' own page, in parts (\Theme\Pillows::SECTIONS): the pillows
 * with eyes (Kružić, Kockasti, Smajli), the flowers (Cvetić, Latica,
 * Šarenko), then the long Dugonja with its four friends' heads. One card per
 * shape with its colours as swatches, up top where they can be bought, then
 * copy for what
 * people search for (jastuk za stolicu, ukrasni jastuk, plišani jastuk, jastuk
 * za dečiju sobu…). It says only what the photographs show — no size or fibre
 * content until the shop has them to state.
 *
 * Rendered for the page \Theme\Pages creates under this slug; the products
 * come from \Theme\Pillows. Until they exist the page still reads, without the
 * cards.
 *
 * @package CosyPaw
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$cosypaw_pillows = class_exists( '\Theme\Pillows' ) ? \Theme\Pillows::products() : array();
$cosypaw_long    = \Theme\Pages::url( 'dugi' );

// The shapes in their parts (the faces first, three to a row); the Dugonja (one variable product, opening on
// its group photograph) has a part of its own, after them.
$cosypaw_groups   = $cosypaw_pillows ? \Theme\Pillows::groups( $cosypaw_pillows ) : array();
$cosypaw_sections = \Theme\Pillows::sections( $cosypaw_groups );
$cosypaw_dugonja  = class_exists( '\Theme\Dugonja' ) ? \Theme\Dugonja::group() : null;
$cosypaw_dugonja_on_sale = null !== $cosypaw_dugonja && \Theme\Dugonja::on_sale( $cosypaw_dugonja );
if ( null !== $cosypaw_dugonja ) {
	$cosypaw_sections[ __( 'Dugi jastuk Dugonja', 'cosypaw' ) ] = array( $cosypaw_dugonja );
	$cosypaw_groups[] = $cosypaw_dugonja;
}
?>

<main id="primary" class="site-main collection" tabindex="-1">

	<section class="section collection__intro">
		<nav class="collection__crumbs" aria-label="<?php esc_attr_e( 'Putanja', 'cosypaw' ); ?>">
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Početna', 'cosypaw' ); ?></a>
			<span aria-hidden="true">›</span>
			<span aria-current="page"><?php esc_html_e( 'Cuddle Puff jastuci', 'cosypaw' ); ?></span>
		</nav>

		<div class="section__head">
			<span class="eyebrow"><?php esc_html_e( 'Cuddle Puff jastuci', 'cosypaw' ); ?></span>
			<h1 class="section__title"><?php esc_html_e( 'Mekani Cuddle Puff jastuci sa okicama', 'cosypaw' ); ?></h1>
			<p class="section__lead">
				<?php
				echo esc_html(
					sprintf(
						// Announced only while a friend can still be bought.
						$cosypaw_dugonja_on_sale
							/* translators: %s: formatted price of one pillow. */
							? __( 'Punašni plišani jastuci u šest oblika. Sa okicama: Kružić i Kockasti, sa vezenim kljunićem i listićem, i nasmejani Smajli. Cvetovi: čupavi Cvetić, rebrasta Latica i premium Šarenko. Tu je i dugi jastuk Dugonja od 100 cm, u četiri lika. Za stolicu, sofu, krevet ili dečiju sobu, od %s.', 'cosypaw' )
							/* translators: %s: formatted price of one pillow. */
							: __( 'Punašni plišani jastuci u šest oblika. Sa okicama: Kružić i Kockasti, sa vezenim kljunićem i listićem, i nasmejani Smajli. Cvetovi: čupavi Cvetić, rebrasta Latica i premium Šarenko. Za stolicu, sofu, krevet ili dečiju sobu, od %s.', 'cosypaw' ),
						\Theme\Catalog::format_price( \Theme\Pillows::from_price( $cosypaw_pillows ) )
					)
				);
				?>
			</p>
		</div>
	</section>

	<?php if ( $cosypaw_sections ) : ?>
		<?php // #jastuci is where "Poruči" below and older links land: the first part. ?>
		<div id="jastuci">
			<?php $cosypaw_part = 0; ?>
			<?php foreach ( $cosypaw_sections as $cosypaw_title => $cosypaw_in ) : ?>
				<section class="section collection__group cloths-section" id="<?php echo esc_attr( 'jastuci-' . ( ++$cosypaw_part ) ); ?>">
					<div class="section__head">
						<h2 class="section__title"><?php echo esc_html( (string) $cosypaw_title ); ?></h2>
					</div>
					<?php
					get_template_part(
						'template-parts/swatch-cards',
						null,
						array(
							'groups' => $cosypaw_in,
							'id'     => 'jastuk-' . $cosypaw_part,
						)
					);
					?>
				</section>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>

	<?php
	get_template_part(
		'template-parts/bundle-section',
		null,
		array(
			'keys'  => array( 'kutak-za-decju-sobu', 'novi-dom', 'za-dvoje' ),
			'id'    => 'poklon-paketi',
			'title' => __( 'Cuddle Puff jastuci u poklon paketu', 'cosypaw' ),
			'lead'  => __( 'Uz peškire i krpice, jeftinije nego posebno.', 'cosypaw' ),
		)
	);
	?>

	<section id="jastuci-za-dom" class="section seo-copy">
		<div class="section__head">
			<span class="eyebrow"><?php esc_html_e( 'Jastuci za dom', 'cosypaw' ); ?></span>
			<h2 class="section__title"><?php esc_html_e( 'Jastuk za stolicu, ukrasni jastuk i plišani drug u jednom', 'cosypaw' ); ?></h2>
		</div>

		<div class="seo-copy__body">
			<p><?php esc_html_e( 'Cuddle Puff je od rebrastog pliša, mekan i punašan, pa je udoban kao jastuk za stolicu ili fotelju. Koristi ga u kuhinji, za radnim stolom ili u dnevnoj sobi.', 'cosypaw' ); ?></p>

			<p><?php esc_html_e( 'Ima šest oblika. Kružić ima talasaste ivice, a Kockasti je četvrtast sa istim obrubom. Oba imaju vezene okice, žuti kljunić, zeleni listić i omčicu za kačenje. Cvetić je od čupavog pliša, sa punašnim laticama oko sredine u drugoj boji. Latica je od rebrastog pliša, sa pet latica u obliku srca oko krem sredine. Smajli je cvet sa vezenim nasmejanim licem na sredini. Premium Šarenko ima pet šarenih latica, vezeno lice i srce na stomaku. Svi osim Šarenka imaju po nekoliko boja.', 'cosypaw' ); ?></p>

			<p><?php esc_html_e( 'Dugonja je dugi plišani jastuk od 100 cm za grljenje, spavanje na boku i odmor, od mekanog antialergijskog pliša koji zadržava oblik. Biraš svog drugara po glavici: lav Lavko, žuti mačak Žuća, sivi mačak Sivko ili roze prasence Slatkiš.', 'cosypaw' ); ?></p>

			<p><?php esc_html_e( 'Na sofi ili krevetu služe kao ukrasni jastuk, a u dečijoj sobi brzo postanu plišani drug za maženje i igru. Dobar su i poklon za useljenje ili rođendan.', 'cosypaw' ); ?></p>

			<p>
				<?php
				if ( '' !== $cosypaw_long ) {
					echo wp_kses(
						sprintf(
							/* translators: %s: link "peškirima sa vezenim medom", to the long towel page. */
							__( 'Jastuke šaljemo širom Srbije za 2–4 dana, a plaćaš pouzećem. Uz jastuk lepo ide i nešto za kupatilo, recimo jedan od %s.', 'cosypaw' ),
							'<a href="' . esc_url( $cosypaw_long ) . '">' . esc_html__( 'peškira sa vezenim medom', 'cosypaw' ) . '</a>'
						),
						array( 'a' => array( 'href' => array() ) )
					);
				} else {
					esc_html_e( 'Jastuke šaljemo širom Srbije za 2–4 dana, a plaćaš pouzećem.', 'cosypaw' );
				}

				// Only while free delivery is switched on — derived, like every
				// other delivery claim on the site.
				$cosypaw_free_min = \Theme\Catalog::free_shipping_min();
				if ( $cosypaw_free_min > 0 ) {
					echo ' ' . esc_html(
						sprintf(
							/* translators: %s: formatted free-delivery threshold, e.g. "2.000 RSD". */
							__( 'Dodaj jastuk uz paket peškira i lakše stigni do besplatne dostave od %s.', 'cosypaw' ),
							\Theme\Catalog::format_price( $cosypaw_free_min )
						)
					);
				}
				?>
			</p>
		</div>

		<?php if ( $cosypaw_groups ) : ?>
			<div class="seo-copy__cta">
				<a href="#jastuci" class="btn btn--primary"><?php esc_html_e( 'Poruči Cuddle Puff jastuk', 'cosypaw' ); ?></a>
			</div>
		<?php endif; ?>
	</section>
</main>

<?php
get_footer();
