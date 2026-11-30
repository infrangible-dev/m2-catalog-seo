<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogSeo\Observer;

use FeWeDev\Base\Variables;
use Infrangible\CatalogSeo\Model\Sitemap\PageMap;
use Infrangible\Sitemap\Model\ISitemapUrl;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * Adds the PageMap with the name of the category to its URL in the sitemap.
 */
class InfrangibleSitemapTransformCategory implements ObserverInterface
{
    /**
     * @param PageMap $pageMap
     * @param Variables $variables
     */
    public function __construct(protected PageMap $pageMap, protected Variables $variables)
    {
    }

    /**
     * Adds the PageMap to the URL of the category.
     *
     * @param Observer $observer
     *
     * @return void
     */
    public function execute(Observer $observer): void
    {
        $event = $observer->getEvent();
        $sitemapUrl = $event->getData('sitemap_url');
        $categoryData = $event->getData('category_data');

        if (! $sitemapUrl instanceof ISitemapUrl || ! is_array($categoryData) || ! $this->pageMap->isEnabled()) {
            return;
        }

        $this->pageMap->addDocument(
            $sitemapUrl,
            [
                'title' => $this->pageMap->isTitleEnabled() ?
                    trim($this->variables->stringValueOrDefault($categoryData[ 'name' ] ?? null)) : ''
            ]
        );
    }
}
