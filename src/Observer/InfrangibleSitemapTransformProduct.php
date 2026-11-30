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
 * Adds the PageMap with the name and the rating of the product to its URL in the sitemap.
 */
class InfrangibleSitemapTransformProduct implements ObserverInterface
{
    /**
     * @param PageMap $pageMap
     * @param Variables $variables
     */
    public function __construct(protected PageMap $pageMap, protected Variables $variables)
    {
    }

    /**
     * Adds the PageMap to the URL of the product.
     *
     * @param Observer $observer
     *
     * @return void
     */
    public function execute(Observer $observer): void
    {
        $event = $observer->getEvent();
        $sitemapUrl = $event->getData('sitemap_url');
        $productData = $event->getData('product_data');

        if (! $sitemapUrl instanceof ISitemapUrl || ! is_array($productData) || ! $this->pageMap->isEnabled()) {
            return;
        }

        $attributes = [
            'title' => $this->pageMap->isTitleEnabled() ?
                trim($this->variables->stringValueOrDefault($productData[ 'name' ] ?? null)) : ''
        ];

        if ($this->pageMap->isReviewEnabled()) {
            $reviewSummary = $productData[ 'review_summary' ] ?? null;
            $ratingSummary = is_array($reviewSummary) ? ($reviewSummary[ 'rating_summary' ] ?? null) : null;

            // the rating in percent as stars from 0.5 to 5 in steps of 0.5
            $attributes[ 'review' ] = is_numeric($ratingSummary) && $ratingSummary > 0 ?
                (string)(round((float)$ratingSummary / 10) / 2) : '';
        }

        $this->pageMap->addDocument($sitemapUrl, $attributes);
    }
}
