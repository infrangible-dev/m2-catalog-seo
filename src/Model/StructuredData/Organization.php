<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogSeo\Model\StructuredData;

use Infrangible\CatalogSeo\Model\Config;
use Infrangible\CatalogSeo\Model\Text;
use Infrangible\Core\Helper\Stores;

/**
 * The structured data of the shop as organization (schema.org Store or one of its types) of the current store.
 */
class Organization
{
    /** The properties of the address and their settings. */
    private const ADDRESS_PROPERTIES = [
        'streetAddress'   => 'street_address',
        'postalCode'      => 'postal_code',
        'addressLocality' => 'address_locality',
        'addressCountry'  => 'address_country'
    ];

    /** Further properties and their settings; settings with several lines give a list. */
    private const PROPERTIES = [
        'currenciesAccepted' => 'currencies_accepted',
        'openingHours'       => 'opening_hours',
        'paymentAccepted'    => 'payment_accepted',
        'priceRange'         => 'price_range',
        'sameAs'             => 'same_as'
    ];

    /**
     * @param Config $config
     * @param Stores $storeHelper
     * @param Text $text
     */
    public function __construct(
        protected Config $config,
        protected Stores $storeHelper,
        protected Text $text
    ) {
    }

    /**
     * Checks whether the structured data of the organization is shown.
     *
     * @return bool
     */
    public function isEnabled(): bool
    {
        return $this->config->isEnabled('rich_snippets/organization');
    }

    /**
     * Returns the structured data of the organization, without the properties that are not set.
     *
     * @return array<string, mixed>
     */
    public function getData(): array
    {
        $type = $this->config->getValue('rich_snippets/organization_type');
        $name = $this->config->getStoreValue('general/store_information/name');
        $logo = $this->storeHelper->getSiteLogo();

        $data = [
            '@context'    => 'https://schema.org',
            '@type'       => $type !== '' ? $type : 'Store',
            'name'        => $name !== '' ? $name :
                $this->text->clean($this->config->getStoreValue('design/head/default_title')),
            'description' => $this->text->clean($this->config->getStoreValue('design/head/default_description')),
            'logo'        => $logo,
            'image'       => $logo,
            'email'       => $this->config->getStoreValue('trans_email/ident_general/email'),
            'telephone'   => $this->config->getStoreValue('general/store_information/phone'),
            'url'         => $this->storeHelper->getWebUrl()
        ];

        $address = $this->getProperties(self::ADDRESS_PROPERTIES);

        if (count($address) > 0) {
            $data[ 'address' ] = ['@type' => 'PostalAddress'] + $address;
        }

        return array_filter(
            $data + $this->getProperties(self::PROPERTIES),
            static fn(mixed $value): bool => $value !== ''
        );
    }

    /**
     * Returns the properties whose settings are set; settings with several lines give a list of the lines.
     *
     * @param array $properties the settings by property
     *
     * @phpstan-param array<string, string> $properties
     *
     * @return array<string, string|list<string>>
     */
    private function getProperties(array $properties): array
    {
        $values = [];

        foreach ($properties as $property => $setting) {
            $value = $this->config->getValue('rich_snippets/' . $setting);

            if ($value === '') {
                continue;
            }

            $lines = array_values(
                array_filter(
                    array_map('trim', preg_split('/\R/', $value) ?: [$value]),
                    static fn(string $line): bool => $line !== ''
                )
            );

            $values[ $property ] = count($lines) > 1 ? $lines : $value;
        }

        return $values;
    }
}
