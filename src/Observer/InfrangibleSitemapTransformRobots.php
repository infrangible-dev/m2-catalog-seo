<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogSeo\Observer;

use Infrangible\CatalogSeo\Model\Robots;
use Infrangible\Sitemap\Model\ISitemapUrl;
use Magento\Cms\Model\Page;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * Keeps products, categories and CMS pages with NOINDEX out of the sitemap, because search engines report URLs that
 * are in the sitemap but must not be indexed.
 */
class InfrangibleSitemapTransformRobots implements ObserverInterface
{
    /**
     * @param Robots $robots
     */
    public function __construct(protected Robots $robots)
    {
    }

    /**
     * Empties the URL, so that the sitemap leaves it out.
     *
     * @param Observer $observer
     *
     * @return void
     */
    public function execute(Observer $observer): void
    {
        $event = $observer->getEvent();
        $sitemapUrl = $event->getData('sitemap_url');
        $entityData = $event->getData('product_data') ?? $event->getData('category_data');
        $cmsPage = $event->getData('cms_page');

        $robots = $cmsPage instanceof Page ? $cmsPage->getData(Robots::ATTRIBUTE_CODE) :
            (is_array($entityData) ? $entityData[ Robots::ATTRIBUTE_CODE ] ?? null : null);

        // the export has the selected option of an attribute as array with the keys "id" and "value"
        if (is_array($robots)) {
            $robots = $robots[ 'id' ] ?? null;
        }

        if ($sitemapUrl instanceof ISitemapUrl && $this->robots->isNoIndex($robots)) {
            $sitemapUrl->setUrl('');
        }
    }
}
