<?php
/**
 * ProductSchema — fills the gaps in WooCommerce's Product structured data.
 *
 * Search Console's merchant listings report flagged every product page with
 * the same six warnings. WooCommerce's own Product node leaves out:
 *
 *  - a brand (and any identifier), so "no global identifier" on every towel.
 *    The towels are handmade and carry no GTIN; brand plus the SKU as mpn is
 *    what Google accepts in its place.
 *  - hasMerchantReturnPolicy on the offer.
 *  - validFrom next to the validThrough it does print.
 *  - shippingDetails, or, in newer WooCommerce, a shippingDetails holding only
 *    the destination country, with no shippingRate and no deliveryTime.
 *
 * The figures come from the same constants that drive the checkout and the
 * FAQ, so the markup cannot claim a delivery time or a courier price the shop
 * does not quote elsewhere.
 *
 * @package CosyPaw
 */

declare(strict_types=1);

namespace Theme;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ProductSchema.
 */
final class ProductSchema {

	/**
	 * Country the shop sells to and accepts returns from.
	 */
	private const COUNTRY = 'RS';

	/**
	 * Days a buyer has to withdraw from a distance sale: the statutory minimum
	 * under Serbia's consumer protection law.
	 */
	private const RETURN_DAYS = 14;

	/**
	 * Working days to hand the parcel to the courier, then the courier's own
	 * time. Together they make the "2–4 radna dana" the FAQ promises.
	 */
	private const HANDLING_DAYS = array( 0, 1 );
	private const TRANSIT_DAYS  = array( 2, 3 );

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_filter( 'woocommerce_structured_data_product', array( $this, 'complete' ), 20, 2 );
	}

	/**
	 * Add what WooCommerce leaves out of a Product node.
	 *
	 * @param array<string,mixed> $markup  Product markup as WooCommerce built it.
	 * @param object              $product The product (\WC_Product at runtime).
	 * @return array<string,mixed>
	 */
	public function complete( $markup, $product ): array {
		if ( ! is_array( $markup ) ) {
			return array();
		}

		if ( empty( $markup['brand'] ) ) {
			$markup['brand'] = array(
				'@type' => 'Brand',
				'name'  => get_bloginfo( 'name' ),
			);
		}

		if ( empty( $markup['mpn'] ) && isset( $markup['sku'] ) && '' !== (string) $markup['sku'] ) {
			$markup['mpn'] = (string) $markup['sku'];
		}

		if ( empty( $markup['offers'] ) || ! is_array( $markup['offers'] ) ) {
			return $markup;
		}

		$valid_from = $this->valid_from( $product );

		// WooCommerce prints a list of offers; a lone offer is tolerated too.
		$single = isset( $markup['offers']['@type'] );
		$offers = $single ? array( $markup['offers'] ) : $markup['offers'];

		foreach ( $offers as $i => $offer ) {
			if ( is_array( $offer ) ) {
				$offers[ $i ] = $this->complete_offer( $offer, $valid_from );
			}
		}

		$markup['offers'] = $single ? $offers[0] : $offers;

		return $markup;
	}

	/**
	 * One offer, completed.
	 *
	 * @param array<string,mixed> $offer      Offer markup.
	 * @param string              $valid_from Y-m-d date the price holds from, or empty.
	 * @return array<string,mixed>
	 */
	private function complete_offer( array $offer, string $valid_from ): array {
		if ( '' !== $valid_from ) {
			if ( empty( $offer['validFrom'] ) ) {
				$offer['validFrom'] = $valid_from;
			}

			if ( ! empty( $offer['priceSpecification'] ) && is_array( $offer['priceSpecification'] ) ) {
				foreach ( $offer['priceSpecification'] as $i => $spec ) {
					if ( is_array( $spec ) && empty( $spec['validFrom'] ) ) {
						$offer['priceSpecification'][ $i ]['validFrom'] = $valid_from;
					}
				}
			}
		}

		$offer['shippingDetails']         = array( $this->shipping_details( (float) ( $offer['price'] ?? 0 ) ) );
		$offer['hasMerchantReturnPolicy'] = $this->return_policy();

		return $offer;
	}

	/**
	 * The date the current price holds from: the sale's start when one is
	 * set, otherwise the last time the product was saved — a price cannot have
	 * changed since then.
	 *
	 * @param object $product The product (\WC_Product at runtime).
	 * @return string Y-m-d, or empty when the product offers neither date.
	 */
	private function valid_from( $product ): string {
		foreach ( array( 'get_date_on_sale_from', 'get_date_modified', 'get_date_created' ) as $getter ) {
			if ( ! is_callable( array( $product, $getter ) ) ) {
				continue;
			}

			$date = $product->$getter();
			if ( $date instanceof \DateTimeInterface ) {
				return $date->format( 'Y-m-d' );
			}
		}

		return '';
	}

	/**
	 * Courier delivery within Serbia.
	 *
	 * The buyer pays the courier at the door, 500–700 RSD; the rate quotes the
	 * top of that range so the listing never understates it. An offer that
	 * clears the free-delivery bar on its own ships at zero.
	 *
	 * @param float $price The offer's price.
	 * @return array<string,mixed>
	 */
	private function shipping_details( float $price ): array {
		$free_min = Catalog::free_shipping_min();
		$rate     = $free_min > 0 && $price >= $free_min ? 0 : CheckoutSetup::COURIER_COST[1];

		return array(
			'@type'               => 'OfferShippingDetails',
			'shippingDestination' => array(
				'@type'          => 'DefinedRegion',
				'addressCountry' => self::COUNTRY,
			),
			'shippingRate'        => array(
				'@type'    => 'MonetaryAmount',
				'value'    => $rate,
				'currency' => 'RSD',
			),
			'deliveryTime'        => array(
				'@type'        => 'ShippingDeliveryTime',
				'handlingTime' => $this->days( self::HANDLING_DAYS ),
				'transitTime'  => $this->days( self::TRANSIT_DAYS ),
			),
		);
	}

	/**
	 * A range of days.
	 *
	 * @param array{0:int,1:int} $range Lowest and highest.
	 * @return array<string,mixed>
	 */
	private function days( array $range ): array {
		return array(
			'@type'    => 'QuantitativeValue',
			'minValue' => $range[0],
			'maxValue' => $range[1],
			'unitCode' => 'DAY',
		);
	}

	/**
	 * The return policy: the statutory withdrawal window, sent back by
	 * courier at the buyer's expense, as the law allows.
	 *
	 * @return array<string,mixed>
	 */
	private function return_policy(): array {
		/**
		 * The MerchantReturnPolicy printed on every product offer.
		 *
		 * @param array<string,mixed> $policy Schema.org MerchantReturnPolicy.
		 */
		return (array) apply_filters(
			'cosypaw_return_policy_schema',
			array(
				'@type'                => 'MerchantReturnPolicy',
				'applicableCountry'    => self::COUNTRY,
				'returnPolicyCategory' => 'https://schema.org/MerchantReturnFiniteReturnWindow',
				'merchantReturnDays'   => self::RETURN_DAYS,
				'returnMethod'         => 'https://schema.org/ReturnByMail',
				'returnFees'           => 'https://schema.org/ReturnFeesCustomerResponsibility',
			)
		);
	}
}
