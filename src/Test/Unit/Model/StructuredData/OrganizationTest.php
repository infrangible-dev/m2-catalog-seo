<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogSeo\Test\Unit\Model\StructuredData;

use Infrangible\CatalogSeo\Model\StructuredData\Organization;
use Infrangible\CatalogSeo\Model\Text;
use Infrangible\CatalogSeo\Test\Unit\ConfigTestCase;

/**
 * Tests the structured data of the organization.
 */
class OrganizationTest extends ConfigTestCase
{
    /**
     * Creates the organization data with the settings.
     *
     * @param array<string, string> $values
     *
     * @return Organization
     */
    private function createOrganization(array $values): Organization
    {
        return new Organization($this->createConfig($values), $this->createStoreHelper($values), new Text());
    }

    /**
     * The organization has the settings that are set; settings with several lines are lists.
     */
    public function testReturnsTheSetProperties(): void
    {
        $organization = $this->createOrganization(
            [
                'infrangible_catalogseo/rich_snippets/organization'        => '1',
                'infrangible_catalogseo/rich_snippets/organization_type'   => 'ClothingStore',
                'infrangible_catalogseo/rich_snippets/street_address'      => 'Main Street 1',
                'infrangible_catalogseo/rich_snippets/address_country'     => 'DE',
                'infrangible_catalogseo/rich_snippets/opening_hours'       => "Mo-Fr 09:00-18:00\r\n\r\nSa 10:00-14:00",
                'infrangible_catalogseo/rich_snippets/price_range'         => '$$',
                'general/store_information/name'                           => 'Luma',
                'general/store_information/phone'                          => '+49 30 123',
                'design/head/default_description'                          => '<b>Fashion</b> &amp; more'
            ]
        );

        $this->assertTrue($organization->isEnabled());
        $this->assertSame(
            [
                '@context'     => 'https://schema.org',
                '@type'        => 'ClothingStore',
                'name'         => 'Luma',
                'description'  => 'Fashion & more',
                'logo'         => 'https://shop.test/media/logo/logo.png',
                'image'        => 'https://shop.test/media/logo/logo.png',
                'telephone'    => '+49 30 123',
                'url'          => 'https://shop.test/',
                'address'      => [
                    '@type'          => 'PostalAddress',
                    'streetAddress'  => 'Main Street 1',
                    'addressCountry' => 'DE'
                ],
                'openingHours' => ['Mo-Fr 09:00-18:00', 'Sa 10:00-14:00'],
                'priceRange'   => '$$'
            ],
            $organization->getData()
        );
    }

    /**
     * Without name of the store the default title is the name, without type the organization is a store.
     */
    public function testFallsBackToTheDefaultTitle(): void
    {
        $data = $this->createOrganization(['design/head/default_title' => 'Magento Commerce'])->getData();

        $this->assertSame('Store', $data[ '@type' ] ?? null);
        $this->assertSame('Magento Commerce', $data[ 'name' ] ?? null);
        $this->assertArrayNotHasKey('address', $data);
        $this->assertArrayNotHasKey('email', $data);
    }
}
