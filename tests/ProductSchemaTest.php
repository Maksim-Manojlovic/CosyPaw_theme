<?php
/**
 * Unit tests for the Product structured-data completion.
 *
 * @package CosyPaw\Tests
 */

declare(strict_types=1);

namespace Theme\Tests;

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;
use Theme\ProductSchema;

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

require_once dirname( __DIR__ ) . '/inc/Catalog.php';
require_once dirname( __DIR__ ) . '/inc/CheckoutSetup.php';
require_once dirname( __DIR__ ) . '/inc/ProductSchema.php';

final class ProductSchemaTest extends TestCase {

	protected function setUp(): void {
		parent::setUp();
		Monkey\setUp();

		Functions\stubs(
			array(
				'add_filter'   => true,
				'get_bloginfo' => 'CosyPaw',
			)
		);
	}

	protected function tearDown(): void {
		Monkey\tearDown();
		parent::tearDown();
	}

	/**
	 * A product offering only the dates WC_Product would.
	 *
	 * @return object
	 */
	private function product(): object {
		return new class() {
			public function get_date_on_sale_from() {
				return null;
			}

			public function get_date_modified() {
				return new \DateTimeImmutable( '2026-10-14 09:30:00' );
			}
		};
	}

	/**
	 * The markup the live shop printed for a towel, trimmed.
	 *
	 * @param string $price Offer price.
	 * @return array<string,mixed>
	 */
	private function markup( string $price = '790' ): array {
		return array(
			'@type'  => 'Product',
			'name'   => 'Bundeva',
			'sku'    => 197,
			'offers' => array(
				array(
					'@type'              => 'Offer',
					'priceSpecification' => array(
						array(
							'@type'         => 'UnitPriceSpecification',
							'price'         => $price,
							'priceCurrency' => 'RSD',
							'validThrough'  => '2027-12-31',
						),
					),
					'price'              => $price,
					'priceCurrency'      => 'RSD',
					'shippingDetails'    => array(
						array(
							'@type'               => 'OfferShippingDetails',
							'shippingDestination' => array(
								array(
									'@type'          => 'DefinedRegion',
									'addressCountry' => 'RS',
								),
							),
						),
					),
				),
			),
		);
	}

	public function test_it_adds_a_brand_and_the_sku_as_mpn(): void {
		$out = ( new ProductSchema() )->complete( $this->markup(), $this->product() );

		$this->assertSame( array( '@type' => 'Brand', 'name' => 'CosyPaw' ), $out['brand'] );
		$this->assertSame( '197', $out['mpn'] );
	}

	public function test_it_dates_the_offer_and_its_price_specification(): void {
		$offer = ( new ProductSchema() )->complete( $this->markup(), $this->product() )['offers'][0];

		$this->assertSame( '2026-10-14', $offer['validFrom'] );
		$this->assertSame( '2026-10-14', $offer['priceSpecification'][0]['validFrom'] );
		$this->assertSame( '2027-12-31', $offer['priceSpecification'][0]['validThrough'] );
	}

	public function test_shipping_details_carry_a_rate_and_a_delivery_time(): void {
		$details = ( new ProductSchema() )->complete( $this->markup(), $this->product() )['offers'][0]['shippingDetails'];

		$this->assertCount( 1, $details );
		$this->assertSame( 700, $details[0]['shippingRate']['value'] );
		$this->assertSame( 'RSD', $details[0]['shippingRate']['currency'] );
		$this->assertSame( 2, $details[0]['deliveryTime']['transitTime']['minValue'] );
		$this->assertSame( 'DAY', $details[0]['deliveryTime']['handlingTime']['unitCode'] );
	}

	public function test_an_offer_over_the_free_delivery_bar_ships_free(): void {
		$details = ( new ProductSchema() )->complete( $this->markup( '2980' ), $this->product() )['offers'][0]['shippingDetails'];

		$this->assertSame( 0, $details[0]['shippingRate']['value'] );
	}

	public function test_every_offer_gets_the_return_policy(): void {
		$policy = ( new ProductSchema() )->complete( $this->markup(), $this->product() )['offers'][0]['hasMerchantReturnPolicy'];

		$this->assertSame( 'RS', $policy['applicableCountry'] );
		$this->assertSame( 14, $policy['merchantReturnDays'] );
		$this->assertSame( 'https://schema.org/MerchantReturnFiniteReturnWindow', $policy['returnPolicyCategory'] );
	}

	public function test_an_existing_brand_is_kept(): void {
		$markup          = $this->markup();
		$markup['brand'] = array( '@type' => 'Brand', 'name' => 'Other' );

		$out = ( new ProductSchema() )->complete( $markup, $this->product() );

		$this->assertSame( 'Other', $out['brand']['name'] );
	}
}
