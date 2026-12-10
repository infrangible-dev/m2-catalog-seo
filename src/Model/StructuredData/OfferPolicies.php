<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogSeo\Model\StructuredData;

use Infrangible\CatalogSeo\Model\Config;

/**
 * The shipping details (schema.org OfferShippingDetails) and the return policy (schema.org MerchantReturnPolicy) of the
 * offers of products, from the settings of the store.
 */
class OfferPolicies
{
    /** The return policy with a limited number of days. */
    public const RETURN_FINITE = 'MerchantReturnFiniteReturnWindow';

    /** The return policy without limit of days. */
    public const RETURN_UNLIMITED = 'MerchantReturnUnlimitedWindow';

    /** No returns. */
    public const RETURN_NOT_PERMITTED = 'MerchantReturnNotPermitted';

    /**
     * @param Config $config
     */
    public function __construct(protected Config $config)
    {
    }

    /**
     * Returns the shipping details of offers.
     *
     * The shipping rate comes from the setting "Shipping Rate", else from the price of the carrier Flat Rate if it is
     * active. Without rate there are no shipping details.
     *
     * @param string $currency the code of the currency of the offer
     *
     * @return array<string, mixed>|null null without shipping details
     */
    public function getShippingDetails(string $currency): ?array
    {
        if (! $this->config->isEnabled('rich_snippets/shipping_details')) {
            return null;
        }

        $rate = $this->getShippingRate();

        if ($rate === null) {
            return null;
        }

        $shippingDetails = [
            '@type'               => 'OfferShippingDetails',
            'shippingRate'        => ['@type' => 'MonetaryAmount', 'value' => $rate, 'currency' => $currency],
            'shippingDestination' => array_map(
                static fn(string $country): array => ['@type' => 'DefinedRegion', 'addressCountry' => $country],
                $this->getCountries('rich_snippets/shipping_countries')
            )
        ];

        $deliveryTime = array_filter(
            [
                'handlingTime' => $this->getDays('handling_time'),
                'transitTime'  => $this->getDays('transit_time')
            ]
        );

        if (count($deliveryTime) > 0) {
            $shippingDetails[ 'deliveryTime' ] = ['@type' => 'ShippingDeliveryTime'] + $deliveryTime;
        }

        return $shippingDetails;
    }

    /**
     * Returns the return policy of offers.
     *
     * @return array<string, mixed>|null null without return policy
     */
    public function getReturnPolicy(): ?array
    {
        if (! $this->config->isEnabled('rich_snippets/return_policy')) {
            return null;
        }

        $category = $this->config->getValue('rich_snippets/return_policy_category');

        if (! in_array($category, [self::RETURN_FINITE, self::RETURN_UNLIMITED, self::RETURN_NOT_PERMITTED], true)) {
            $category = self::RETURN_FINITE;
        }

        $returnPolicy = [
            '@type'                => 'MerchantReturnPolicy',
            'applicableCountry'    => $this->getCountries('rich_snippets/return_countries'),
            'returnPolicyCategory' => 'https://schema.org/' . $category
        ];

        if ($category === self::RETURN_NOT_PERMITTED) {
            return $returnPolicy;
        }

        if ($category === self::RETURN_FINITE) {
            $returnPolicy[ 'merchantReturnDays' ] = $this->config->getNumber('rich_snippets/return_days');
        }

        $returnMethod = $this->config->getValue('rich_snippets/return_method');

        if ($returnMethod !== '') {
            $returnPolicy[ 'returnMethod' ] = 'https://schema.org/' . $returnMethod;
        }

        $returnFees = $this->config->getValue('rich_snippets/return_fees');

        if ($returnFees !== '') {
            $returnPolicy[ 'returnFees' ] = 'https://schema.org/' . $returnFees;
        }

        return $returnPolicy;
    }

    /**
     * Returns the shipping rate of the setting "Shipping Rate", else the price of the active carrier Flat Rate.
     *
     * @return float|null null without rate
     */
    private function getShippingRate(): ?float
    {
        $rate = str_replace(',', '.', $this->config->getValue('rich_snippets/shipping_rate'));

        if ($rate === '' && $this->config->getStoreValue('carriers/flatrate/active') === '1') {
            $rate = $this->config->getStoreValue('carriers/flatrate/price');
        }

        return is_numeric($rate) ? round((float)$rate, 2) : null;
    }

    /**
     * Returns the minimum and maximum number of days of the setting.
     *
     * @param string $setting the setting without suffix "_min" and "_max", for example "handling_time"
     *
     * @return array<string, mixed>|null null if neither is set
     */
    private function getDays(string $setting): ?array
    {
        $minValue = $this->config->getValue(sprintf('rich_snippets/%s_min', $setting));
        $maxValue = $this->config->getValue(sprintf('rich_snippets/%s_max', $setting));

        if ($minValue === '' && $maxValue === '') {
            return null;
        }

        $minDays = $this->config->getNumber(sprintf('rich_snippets/%s_min', $setting));
        $maxDays = $this->config->getNumber(sprintf('rich_snippets/%s_max', $setting));

        return [
            '@type'    => 'QuantitativeValue',
            'minValue' => $minValue === '' ? $maxDays : $minDays,
            'maxValue' => $maxValue === '' ? $minDays : max($minDays, $maxDays),
            'unitCode' => 'DAY'
        ];
    }

    /**
     * Returns the countries of the setting, else the allowed countries of the store.
     *
     * @param string $path
     *
     * @return list<string> the ISO codes of the countries
     */
    private function getCountries(string $path): array
    {
        $countries = $this->config->getValue($path);

        if ($countries === '') {
            $countries = $this->config->getStoreValue('general/country/allow');
        }

        return array_values(array_filter(array_map('trim', explode(',', $countries))));
    }
}
