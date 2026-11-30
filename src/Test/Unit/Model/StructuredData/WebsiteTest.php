<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogSeo\Test\Unit\Model\StructuredData;

use Infrangible\CatalogSeo\Model\StructuredData\Website;
use Infrangible\CatalogSeo\Test\Unit\ConfigTestCase;
use Magento\Framework\UrlInterface;

/**
 * Tests the structured data of the website.
 */
class WebsiteTest extends ConfigTestCase
{
    /**
     * Creates the website data with the settings.
     *
     * @param array<string, string> $values
     *
     * @return Website
     */
    private function createWebsite(array $values): Website
    {
        $urlBuilder = $this->createStub(UrlInterface::class);
        $urlBuilder->method('getUrl')->willReturnCallback(
            fn(string $route): string => 'https://shop.test/' . $route . '/'
        );

        return new Website($this->createConfig($values), $this->createStoreHelper($values), $urlBuilder);
    }

    /**
     * The website has the URL and the name of the store.
     */
    public function testReturnsTheWebsite(): void
    {
        $website = $this->createWebsite(
            ['infrangible_catalogseo/rich_snippets/website' => '1', 'general/store_information/name' => 'Luma']
        );

        $this->assertTrue($website->isEnabled());
        $this->assertSame(
            [
                '@context' => 'https://schema.org',
                '@type'    => 'WebSite',
                'url'      => 'https://shop.test/',
                'name'     => 'Luma'
            ],
            $website->getData()
        );
    }

    /**
     * The search action points to the search results.
     */
    public function testAddsTheSearchAction(): void
    {
        $website = $this->createWebsite(['infrangible_catalogseo/rich_snippets/search_action' => '1']);

        $data = $website->getData();

        $this->assertFalse($website->isEnabled());
        $this->assertArrayNotHasKey('name', $data);
        $this->assertSame(
            [
                '@type'       => 'SearchAction',
                'target'      => [
                    '@type'       => 'EntryPoint',
                    'urlTemplate' => 'https://shop.test/catalogsearch/result/?q={search_term_string}'
                ],
                'query-input' => 'required name=search_term_string'
            ],
            $data[ 'potentialAction' ] ?? null
        );
    }
}
