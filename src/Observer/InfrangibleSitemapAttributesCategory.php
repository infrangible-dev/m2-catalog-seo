<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogSeo\Observer;

use Magento\Framework\DataObject;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * Loads the names of the categories for the sitemap, for their titles in the PageMap.
 */
class InfrangibleSitemapAttributesCategory implements ObserverInterface
{
    /**
     * Adds the name to the attributes that the sitemap loads.
     *
     * @param Observer $observer
     *
     * @return void
     */
    public function execute(Observer $observer): void
    {
        $attributes = $observer->getEvent()->getData('attributes');

        if (! $attributes instanceof DataObject) {
            return;
        }

        $attributeCodes = $attributes->getData('attributes');
        $attributeCodes = is_array($attributeCodes) ? $attributeCodes : [];

        if (! in_array('name', $attributeCodes, true)) {
            $attributeCodes[] = 'name';
        }

        $attributes->setData('attributes', $attributeCodes);
    }
}
