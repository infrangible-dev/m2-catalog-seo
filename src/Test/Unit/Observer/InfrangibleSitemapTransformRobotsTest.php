<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogSeo\Test\Unit\Observer;

use FeWeDev\Base\Variables;
use Infrangible\CatalogSeo\Model\Robots;
use Infrangible\CatalogSeo\Observer\InfrangibleSitemapAttributesRobots;
use Infrangible\CatalogSeo\Observer\InfrangibleSitemapTransformRobots;
use Infrangible\Sitemap\Model\SitemapUrl;
use Magento\Cms\Model\Page;
use Magento\Framework\DataObject;
use Magento\Framework\Event;
use Magento\Framework\Event\Observer;
use PHPUnit\Framework\TestCase;

/**
 * Tests that the sitemap has no pages with NOINDEX.
 */
class InfrangibleSitemapTransformRobotsTest extends TestCase
{
    /**
     * Products, categories and CMS pages with NOINDEX are left out.
     */
    public function testLeavesOutNoIndex(): void
    {
        $cmsPage = $this->createStub(Page::class);
        $cmsPage->method('getData')->willReturn('NOINDEX,NOFOLLOW');

        // like the export of the sitemap
        $robots = ['id' => 'NOINDEX,FOLLOW', 'value' => 'NOINDEX, FOLLOW'];

        $this->assertFalse($this->isInSitemap(['product_data' => ['meta_robots' => $robots]]));
        $this->assertFalse($this->isInSitemap(['category_data' => ['meta_robots' => $robots]]));
        $this->assertFalse($this->isInSitemap(['cms_page' => $cmsPage]));
    }

    /**
     * All other pages stay in the sitemap.
     */
    public function testKeepsOtherPages(): void
    {
        $robots = ['id' => 'INDEX,FOLLOW', 'value' => 'INDEX, FOLLOW'];

        $this->assertTrue($this->isInSitemap(['product_data' => ['meta_robots' => $robots]]));
        $this->assertTrue($this->isInSitemap(['category_data' => ['name' => 'Bags']]));
        $this->assertTrue($this->isInSitemap(['cms_page' => $this->createStub(Page::class)]));
    }

    /**
     * The sitemap loads the robots in addition to its own attributes.
     */
    public function testLoadsTheAttribute(): void
    {
        $attributes = new DataObject(['attributes' => ['name']]);

        (new InfrangibleSitemapAttributesRobots())->execute(
            new Observer(['event' => new Event(['attributes' => $attributes])])
        );

        $this->assertSame(['name', 'meta_robots'], $attributes->getData('attributes'));
    }

    /**
     * Tells whether the URL of an entity stays in the sitemap.
     *
     * @param array<string, mixed> $data
     *
     * @return bool
     */
    private function isInSitemap(array $data): bool
    {
        $sitemapUrl = new SitemapUrl();
        $sitemapUrl->setUrl('https://shop.test/page.html');

        (new InfrangibleSitemapTransformRobots(new Robots(new Variables())))->execute(
            new Observer(['event' => new Event($data + ['sitemap_url' => $sitemapUrl])])
        );

        return $sitemapUrl->isValid();
    }
}
