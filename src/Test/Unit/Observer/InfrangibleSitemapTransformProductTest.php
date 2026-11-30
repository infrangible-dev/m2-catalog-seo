<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogSeo\Test\Unit\Observer;

use FeWeDev\Base\Variables;
use Infrangible\CatalogSeo\Model\Sitemap\PageMap;
use Infrangible\CatalogSeo\Observer\InfrangibleSitemapAttributesCategory;
use Infrangible\CatalogSeo\Observer\InfrangibleSitemapTransformCategory;
use Infrangible\CatalogSeo\Observer\InfrangibleSitemapTransformProduct;
use Infrangible\CatalogSeo\Test\Unit\ConfigTestCase;
use Infrangible\Sitemap\Model\SitemapUrl;
use Infrangible\Sitemap\Model\SitemapUrlDataObject;
use Infrangible\Sitemap\Model\SitemapUrlDataObjectAttribute;
use Infrangible\Sitemap\Model\SitemapUrlDataObjectAttributeFactory;
use Infrangible\Sitemap\Model\SitemapUrlDataObjectFactory;
use Magento\Framework\DataObject;
use Magento\Framework\Event;
use Magento\Framework\Event\Observer;

/**
 * Tests the PageMap of the sitemap.
 */
class InfrangibleSitemapTransformProductTest extends ConfigTestCase
{
    /**
     * Creates the PageMap with the settings.
     *
     * @param array<string, string> $values
     *
     * @return PageMap
     */
    private function createPageMap(array $values): PageMap
    {
        $dataObjectFactory = $this->createStub(SitemapUrlDataObjectFactory::class);
        $dataObjectFactory->method('create')->willReturnCallback(
            fn(): SitemapUrlDataObject => new SitemapUrlDataObject()
        );

        $attributeFactory = $this->createStub(SitemapUrlDataObjectAttributeFactory::class);
        $attributeFactory->method('create')->willReturnCallback(
            fn(): SitemapUrlDataObjectAttribute => new SitemapUrlDataObjectAttribute()
        );

        return new PageMap($this->createConfig($values), $dataObjectFactory, $attributeFactory);
    }

    /**
     * Creates an observer with the event data.
     *
     * @param array<string, mixed> $data
     *
     * @return Observer
     */
    private function createObserver(array $data): Observer
    {
        return new Observer(['event' => new Event($data)]);
    }

    /**
     * Returns the attributes of the documents of the URL.
     *
     * @param SitemapUrl $sitemapUrl
     *
     * @return list<array<string, string>>
     */
    private function getDocuments(SitemapUrl $sitemapUrl): array
    {
        $documents = [];

        foreach ($sitemapUrl->getDataObjects() as $dataObject) {
            $attributes = [];

            foreach ($dataObject->getAttributes() as $attribute) {
                $attributes[ $attribute->getName() ] = $attribute->getValue();
            }

            $documents[] = ['@type' => $dataObject->getType()] + $attributes;
        }

        return $documents;
    }

    /**
     * Products get their name and their rating in half stars.
     */
    public function testAddsTitleAndRatingOfProducts(): void
    {
        $observer = new InfrangibleSitemapTransformProduct(
            $this->createPageMap(
                [
                    'infrangible_catalogseo/sitemap/enable' => '1',
                    'infrangible_catalogseo/sitemap/title'  => '1',
                    'infrangible_catalogseo/sitemap/review' => '1'
                ]
            ),
            new Variables()
        );

        $sitemapUrl = new SitemapUrl();

        $observer->execute(
            $this->createObserver(
                [
                    'sitemap_url'  => $sitemapUrl,
                    'product_data' => ['name' => 'Joust Duffle Bag', 'review_summary' => ['rating_summary' => '87']]
                ]
            )
        );

        $this->assertSame(
            [['@type' => 'document', 'title' => 'Joust Duffle Bag', 'review' => '4.5']],
            $this->getDocuments($sitemapUrl)
        );
    }

    /**
     * Without enabled attributes or with the PageMap disabled, no document is added.
     */
    public function testAddsNoEmptyDocument(): void
    {
        $sitemapUrl = new SitemapUrl();

        $observer = new InfrangibleSitemapTransformCategory(
            $this->createPageMap(['infrangible_catalogseo/sitemap/enable' => '1']),
            new Variables()
        );
        $observer->execute(
            $this->createObserver(['sitemap_url' => $sitemapUrl, 'category_data' => ['name' => 'Bags']])
        );

        $observer = new InfrangibleSitemapTransformProduct($this->createPageMap([]), new Variables());
        $observer->execute($this->createObserver(['sitemap_url' => $sitemapUrl, 'product_data' => ['name' => 'Bag']]));

        $this->assertSame([], $this->getDocuments($sitemapUrl));
    }

    /**
     * The name of categories is loaded once.
     */
    public function testLoadsTheNameOfCategories(): void
    {
        $attributes = new DataObject(['attributes' => ['url_path', 'name']]);

        (new InfrangibleSitemapAttributesCategory())->execute($this->createObserver(['attributes' => $attributes]));

        $this->assertSame(['url_path', 'name'], $attributes->getData('attributes'));

        $attributes = new DataObject(['attributes' => ['url_path']]);

        (new InfrangibleSitemapAttributesCategory())->execute($this->createObserver(['attributes' => $attributes]));

        $this->assertSame(['url_path', 'name'], $attributes->getData('attributes'));
    }
}
