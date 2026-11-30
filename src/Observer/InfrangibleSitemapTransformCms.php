<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogSeo\Observer;

use FeWeDev\Base\Variables;
use Infrangible\CatalogSeo\Model\Config;
use Infrangible\CatalogSeo\Model\Sitemap\PageMap;
use Infrangible\Sitemap\Model\ISitemapUrl;
use Magento\Cms\Model\Page;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * Adds the PageMap with the title of the CMS page to its URL in the sitemap, except for the 404 page.
 */
class InfrangibleSitemapTransformCms implements ObserverInterface
{
    /**
     * @param PageMap $pageMap
     * @param Config $config
     * @param Variables $variables
     */
    public function __construct(protected PageMap $pageMap, protected Config $config, protected Variables $variables)
    {
    }

    /**
     * Adds the PageMap to the URL of the page.
     *
     * @param Observer $observer
     *
     * @return void
     */
    public function execute(Observer $observer): void
    {
        $event = $observer->getEvent();
        $sitemapUrl = $event->getData('sitemap_url');
        $cmsPage = $event->getData('cms_page');

        if (! $sitemapUrl instanceof ISitemapUrl || ! $cmsPage instanceof Page || ! $this->pageMap->isEnabled() ||
            $cmsPage->getIdentifier() === $this->config->getStoreValue('web/default/cms_no_route')) {
            return;
        }

        $this->pageMap->addDocument(
            $sitemapUrl,
            ['title' => $this->pageMap->isTitleEnabled() ? trim($this->variables->stringValueOrDefault(
                $cmsPage->getTitle()
            )) : '']
        );
    }
}
