<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogSeo\Test\Unit\Model\StructuredData;

use Infrangible\CatalogSeo\Model\StructuredData\OfferPolicies;
use Infrangible\CatalogSeo\Test\Unit\ConfigTestCase;

/**
 * Tests the shipping details and the return policy of offers.
 */
class OfferPoliciesTest extends ConfigTestCase
{
    /**
     * Creates the policies with the settings.
     *
     * @param array<string, string> $values the settings, the paths of the module without section
     *
     * @return OfferPolicies
     */
    private function createOfferPolicies(array $values): OfferPolicies
    {
        $settings = ['general/country/allow' => 'DE,AT'];

        foreach ($values as $path => $value) {
            $settings[ str_contains($path, '/') ? $path : 'infrangible_catalogseo/rich_snippets/' . $path ] = $value;
        }

        return new OfferPolicies($this->createConfig($settings));
    }

    /**
     * Returns the expected number of days.
     *
     * @param int $minValue
     * @param int $maxValue
     *
     * @return array<string, mixed>
     */
    private function days(int $minValue, int $maxValue): array
    {
        return ['@type' => 'QuantitativeValue', 'minValue' => $minValue, 'maxValue' => $maxValue, 'unitCode' => 'DAY'];
    }

    /**
     * The shipping details have the rate, the countries and the handling and transit days of the settings.
     */
    public function testReturnsTheShippingDetails(): void
    {
        $this->assertSame(
            [
                '@type'               => 'OfferShippingDetails',
                'shippingRate'        => ['@type' => 'MonetaryAmount', 'value' => 9.9, 'currency' => 'EUR'],
                'shippingDestination' => [['@type' => 'DefinedRegion', 'addressCountry' => 'DE']],
                'deliveryTime'        => [
                    '@type'        => 'ShippingDeliveryTime',
                    'handlingTime' => $this->days(2, 5),
                    'transitTime'  => $this->days(1, 3)
                ]
            ],
            $this->createOfferPolicies(
                [
                    'shipping_details'   => '1',
                    'shipping_rate'      => '9,90',
                    'shipping_countries' => 'DE',
                    'handling_time_min'  => '2',
                    'handling_time_max'  => '5',
                    'transit_time_min'   => '1',
                    'transit_time_max'   => '3'
                ]
            )->getShippingDetails('EUR')
        );
    }

    /**
     * Without rate, the price of the active carrier Flat Rate; without it, no shipping details. Without countries,
     * the allowed countries of the store; a single number of days is the minimum and the maximum.
     */
    public function testReturnsTheRateOfTheFlatRateCarrier(): void
    {
        $settings = [
            'shipping_details'        => '1',
            'transit_time_max'        => '4',
            'carriers/flatrate/price' => '5.00'
        ];

        $this->assertSame(
            [
                '@type'               => 'OfferShippingDetails',
                'shippingRate'        => ['@type' => 'MonetaryAmount', 'value' => 5.0, 'currency' => 'EUR'],
                'shippingDestination' => [
                    ['@type' => 'DefinedRegion', 'addressCountry' => 'DE'],
                    ['@type' => 'DefinedRegion', 'addressCountry' => 'AT']
                ],
                'deliveryTime'        => [
                    '@type'       => 'ShippingDeliveryTime',
                    'transitTime' => $this->days(4, 4)
                ]
            ],
            $this->createOfferPolicies($settings + ['carriers/flatrate/active' => '1'])->getShippingDetails('EUR')
        );
        $this->assertNull($this->createOfferPolicies($settings)->getShippingDetails('EUR'));
        $this->assertNull(
            $this->createOfferPolicies(['shipping_rate' => '5', 'carriers/flatrate/active' => '1'])
                ->getShippingDetails('EUR')
        );
    }

    /**
     * The return policy has the category, the days, the method, the fees and the countries of the settings.
     */
    public function testReturnsTheReturnPolicy(): void
    {
        $settings = [
            'return_policy'    => '1',
            'return_days'      => '14',
            'return_method'    => 'ReturnByMail',
            'return_fees'      => 'ReturnFeesCustomerResponsibility',
            'return_countries' => 'DE'
        ];

        $this->assertSame(
            [
                '@type'                => 'MerchantReturnPolicy',
                'applicableCountry'    => ['DE'],
                'returnPolicyCategory' => 'https://schema.org/MerchantReturnFiniteReturnWindow',
                'merchantReturnDays'   => 14,
                'returnMethod'         => 'https://schema.org/ReturnByMail',
                'returnFees'           => 'https://schema.org/ReturnFeesCustomerResponsibility'
            ],
            $this->createOfferPolicies($settings)->getReturnPolicy()
        );
        $this->assertSame(
            [
                '@type'                => 'MerchantReturnPolicy',
                'applicableCountry'    => ['DE', 'AT'],
                'returnPolicyCategory' => 'https://schema.org/MerchantReturnUnlimitedWindow',
                'returnFees'           => 'https://schema.org/FreeReturn'
            ],
            $this->createOfferPolicies(
                [
                    'return_policy'          => '1',
                    'return_policy_category' => 'MerchantReturnUnlimitedWindow',
                    'return_days'            => '14',
                    'return_fees'            => 'FreeReturn'
                ]
            )->getReturnPolicy()
        );
        $this->assertSame(
            [
                '@type'                => 'MerchantReturnPolicy',
                'applicableCountry'    => ['DE', 'AT'],
                'returnPolicyCategory' => 'https://schema.org/MerchantReturnNotPermitted'
            ],
            $this->createOfferPolicies(
                ['return_policy_category' => 'MerchantReturnNotPermitted', 'return_countries' => ''] + $settings
            )->getReturnPolicy()
        );
        $this->assertNull($this->createOfferPolicies(['return_days' => '14'])->getReturnPolicy());
    }
}
